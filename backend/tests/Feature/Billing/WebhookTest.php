<?php

namespace Tests\Feature\Billing;

use App\Http\Controllers\IyzicoWebhookController;
use App\Models\Bot;
use App\Models\Client;
use App\Models\PaymentCheckout;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\CreatesCheckouts;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * B4 (Faz 3.3): iyzico webhook'u, imza doğrulaması (X-IYZ-SIGNATURE-V3) ve
 * callback ile aynı idempotent işleyici. "Kullanıcı 3DS sonrası pencereyi
 * kapattı" senaryosu: callback hiç gelmez, ödeme webhook ile tamamlanır.
 */
class WebhookTest extends TestCase
{
    use CreatesCheckouts, RefreshDatabase;

    private const SECRET = 'test-secret-key';

    private Subscription $subscription;

    private Plan $plan;

    private FakeIyzicoGateway $iyzico;

    protected function setUp(): void
    {
        parent::setUp();
        config(['iyzico.secret_key' => self::SECRET]);

        $client = Client::factory()->withBillingProfile()->create();
        User::factory()->forClient($client)->create();
        $this->plan = Plan::factory()->create(['monthly_price' => 990]);
        $this->subscription = Subscription::factory()->for($client)->trialing(now()->subDay())->create();
        $this->iyzico = FakeIyzicoGateway::install($this->app);
    }

    private function payload(string $token = 'tok', string $status = 'SUCCESS'): array
    {
        return [
            'iyziEventType' => 'CHECKOUT_FORM_AUTH',
            'iyziEventTime' => 1733390000000,
            'iyziReferenceCode' => 'ref-1',
            'iyziPaymentId' => 22416,
            'token' => $token,
            'paymentConversationId' => 'chk-'.$this->subscription->id.'-'.$token,
            'status' => $status,
        ];
    }

    private function sendWebhook(array $payload, ?string $signature = null)
    {
        return $this->postJson(route('subscription.webhook'), $payload, [
            'X-IYZ-SIGNATURE-V3' => $signature ?? IyzicoWebhookController::signatureFor($payload, self::SECRET),
        ]);
    }

    public function test_signature_matches_iyzico_documented_formula(): void
    {
        $payload = $this->payload();
        $expected = hash_hmac(
            'sha256',
            self::SECRET.'CHECKOUT_FORM_AUTH'.'22416'.'tok'.$payload['paymentConversationId'].'SUCCESS',
            self::SECRET,
        );

        $this->assertSame($expected, IyzicoWebhookController::signatureFor($payload, self::SECRET));
    }

    public function test_user_closed_the_window_after_3ds_and_webhook_completes_the_payment(): void
    {
        $bot = Bot::factory()->for($this->subscription->client)->create(['is_active' => false, 'paused_at' => now()]);
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutSucceeds('tok', 'pay-webhook');

        // Callback hiç gelmedi; yalnızca iyzico sunucusundan webhook.
        $this->sendWebhook($this->payload())->assertOk()->assertJson(['status' => 'succeeded']);

        $subscription = $this->subscription->fresh();
        $this->assertSame(Subscription::ACTIVE, $subscription->status);
        $this->assertSame('card-token-4242', $subscription->card_token);
        $this->assertSame('webhook', PaymentCheckout::first()->completed_via);
        $this->assertSame(1, SubscriptionPayment::where('iyzico_payment_id', 'pay-webhook')->count());
        $this->assertTrue($bot->fresh()->is_active);

        // Kullanıcı sonra paneli açar: ödeme işlenmiş görünür.
        $this->actingAs($subscription->client->users->first())
            ->get(route('panel.dashboard'))->assertOk();
    }

    public function test_callback_after_webhook_is_already_processed(): void
    {
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutSucceeds('tok');

        $this->sendWebhook($this->payload())->assertOk();
        $periodEnd = $this->subscription->fresh()->current_period_ends_at;

        $this->post(route('subscription.callback'), ['token' => 'tok'])
            ->assertOk()
            ->assertSessionHas('status', 'Bu ödeme zaten işlendi.');

        $this->assertSame(1, SubscriptionPayment::count());
        $this->assertTrue($periodEnd->equalTo($this->subscription->fresh()->current_period_ends_at));
    }

    public function test_webhook_after_callback_does_not_double_process(): void
    {
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutSucceeds('tok');

        $this->post(route('subscription.callback'), ['token' => 'tok'])->assertOk();
        $this->sendWebhook($this->payload())->assertOk()->assertJson(['status' => 'already_processed']);
        $this->sendWebhook($this->payload())->assertOk()->assertJson(['status' => 'already_processed']);

        $this->assertSame(1, SubscriptionPayment::count());
        $this->assertSame('callback', PaymentCheckout::first()->completed_via);
        // Sonuç iyzico'dan yalnızca bir kez çekildi; sonraki bildirimler kayıttan yanıtlandı.
        $this->assertSame(['tok'], $this->iyzico->retrieved);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutSucceeds('tok');

        $this->sendWebhook($this->payload(), str_repeat('a', 64))->assertUnauthorized();

        // Gövdesi değiştirilmiş bildirim de reddedilir.
        $payload = $this->payload();
        $signature = IyzicoWebhookController::signatureFor($payload, self::SECRET);
        $payload['token'] = 'baska-token';
        $this->sendWebhook($payload, $signature)->assertUnauthorized();

        $this->postJson(route('subscription.webhook'), $this->payload())->assertUnauthorized();

        $this->assertSame(Subscription::TRIALING, $this->subscription->fresh()->status);
        $this->assertSame([], $this->iyzico->retrieved);
    }

    public function test_failed_payment_webhook_marks_checkout_failed(): void
    {
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutFails('tok', '3D doğrulama başarısız');

        $this->sendWebhook($this->payload('tok', 'FAILURE'))->assertOk()->assertJson(['status' => 'failed']);

        $this->assertSame(PaymentCheckout::FAILED, PaymentCheckout::first()->status);
        $this->assertSame(Subscription::TRIALING, $this->subscription->fresh()->status);
        $this->assertSame('failed', SubscriptionPayment::first()->status);
    }

    public function test_webhook_body_is_not_trusted_as_the_payment_result(): void
    {
        // Bildirim SUCCESS diyor ama iyzico'dan çekilen sonuç başarısız.
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutFails('tok');

        $this->sendWebhook($this->payload('tok', 'SUCCESS'))->assertOk();

        $this->assertSame(Subscription::TRIALING, $this->subscription->fresh()->status);
    }

    public function test_unknown_token_is_acknowledged_without_changes(): void
    {
        Log::spy();

        $this->sendWebhook($this->payload('bilinmeyen'))->assertOk()->assertJson(['status' => 'not_found']);

        $this->assertSame(0, SubscriptionPayment::count());
    }

    public function test_webhook_route_has_no_csrf_and_no_auth(): void
    {
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutSucceeds('tok');

        $payload = $this->payload();
        $this->post(route('subscription.webhook'), $payload, [
            'X-IYZ-SIGNATURE-V3' => IyzicoWebhookController::signatureFor($payload, self::SECRET),
        ])->assertOk();
    }
}
