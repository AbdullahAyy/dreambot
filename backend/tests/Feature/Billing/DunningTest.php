<?php

namespace Tests\Feature\Billing;

use App\Mail\Billing\PaymentFailedMail;
use App\Models\Bot;
use App\Models\Client;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesCheckouts;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * B7 (Faz 3.3): yenileme reddi → past_due + kart güncelleme linkli
 * e-posta; tekrar denemeler gün 1, 3, 7; her başarısızlıkta e-posta;
 * üçü de başarısızsa `canceled`. Başarılı ödemede botlar tekrar açılır.
 */
class DunningTest extends TestCase
{
    use CreatesCheckouts, RefreshDatabase;

    private User $owner;

    private Subscription $subscription;

    private Bot $bot;

    private FakeIyzicoGateway $iyzico;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        // Komut her gün 03:00'te çalışıyor.
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(3, 0));

        $client = Client::factory()->withBillingProfile()->create();
        $this->owner = User::factory()->forClient($client)->create();
        $this->subscription = Subscription::factory()->for($client)->withCard()->create([
            'current_period_starts_at' => now()->subMonth(),
            'current_period_ends_at' => now()->subMinute(),
        ]);
        $this->bot = Bot::factory()->for($client)->create(['is_active' => true]);
        $this->iyzico = FakeIyzicoGateway::install($this->app);
    }

    private function runOnDay(int $day): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10 + $day)->setTime(3, 0, 5));
        $this->artisan('subscriptions:charge-due')->assertSuccessful();
    }

    public function test_failed_renewal_moves_to_past_due_pauses_bots_and_emails_a_card_link(): void
    {
        $this->iyzico->chargeFails('Yetersiz bakiye');
        $this->runOnDay(0);

        $subscription = $this->subscription->fresh();
        $this->assertSame(Subscription::PAST_DUE, $subscription->status);
        $this->assertSame('2026-12-11', $subscription->next_retry_at->toDateString());
        $this->assertFalse($this->bot->fresh()->is_active);

        Mail::assertQueued(PaymentFailedMail::class, function (PaymentFailedMail $mail) {
            return $mail->hasTo($this->owner->email)
                && ! $mail->final
                && str_contains($mail->render(), route('panel.subscription.card'));
        });

        // Panel kart güncelleme ekranına yönlendirir.
        $this->actingAs($this->owner)->get(route('panel.dashboard'))->assertRedirect(route('panel.subscription.card'));
        $this->actingAs($this->owner)->get(route('panel.subscription.card'))->assertOk()->assertSee('Kartı güncelle ve öde');
    }

    public function test_retries_on_days_1_3_and_7_then_cancels(): void
    {
        foreach (range(1, 4) as $i) {
            $this->iyzico->chargeFails();
        }

        $this->runOnDay(0);
        $this->runOnDay(1);
        $this->assertSame(1, $this->subscription->fresh()->dunning_attempts);
        $this->assertSame('2026-12-13', $this->subscription->fresh()->next_retry_at->toDateString());

        // Gün 2: deneme yok.
        $this->runOnDay(2);
        $this->assertCount(2, $this->iyzico->charges);

        $this->runOnDay(3);
        $this->assertSame('2026-12-17', $this->subscription->fresh()->next_retry_at->toDateString());

        foreach ([4, 5, 6] as $day) {
            $this->runOnDay($day);
        }
        $this->assertCount(3, $this->iyzico->charges);
        $this->assertSame(Subscription::PAST_DUE, $this->subscription->fresh()->status);

        $this->runOnDay(7);

        $subscription = $this->subscription->fresh();
        $this->assertCount(4, $this->iyzico->charges);
        $this->assertSame(Subscription::CANCELED, $subscription->status);
        $this->assertNotNull($subscription->canceled_at);
        $this->assertNull($subscription->next_retry_at);
        Mail::assertQueued(PaymentFailedMail::class, 4);
        Mail::assertQueued(PaymentFailedMail::class, fn (PaymentFailedMail $mail) => $mail->final);
        $this->assertSame(4, SubscriptionPayment::where('status', 'failed')->count());

        // İptal sonrası artık denenmez.
        $this->runOnDay(14);
        $this->assertCount(4, $this->iyzico->charges);
    }

    public function test_successful_retry_recovers_and_resumes_bots(): void
    {
        $this->iyzico->chargeFails();
        $this->runOnDay(0);

        $this->iyzico->chargeSucceeds('pay-retry');
        $this->runOnDay(1);

        $subscription = $this->subscription->fresh();
        $this->assertSame(Subscription::ACTIVE, $subscription->status);
        $this->assertSame(0, $subscription->dunning_attempts);
        $this->assertNull($subscription->next_retry_at);
        // Hizmet duraklatılmıştı: yeni dönem ödeme anında başlar.
        $this->assertSame('2026-12-11', $subscription->current_period_starts_at->toDateString());
        $this->assertTrue($this->bot->fresh()->is_active);
    }

    public function test_paying_with_a_new_card_during_dunning_recovers_immediately(): void
    {
        $this->iyzico->chargeFails();
        $this->runOnDay(0);
        $this->travelTo(now()->addDays(2));

        $this->actingAs($this->owner)->postJson(route('panel.subscription.card.start'))->assertOk();
        $this->assertSame('recovery', $this->iyzico->checkouts[0]['purpose']);
        $this->assertSame(990.0, $this->iyzico->checkouts[0]['amount']);

        $this->iyzico->checkoutSucceeds('fake-token-1', 'pay-new-card', '1111');
        $this->post(route('subscription.callback'), ['token' => 'fake-token-1'])
            ->assertOk()
            ->assertSessionHas('status');

        $subscription = $this->subscription->fresh();
        $this->assertSame(Subscription::ACTIVE, $subscription->status);
        $this->assertSame('1111', $subscription->card_last4);
        $this->assertNull($subscription->next_retry_at);
        $this->assertTrue($this->bot->fresh()->is_active);
        $this->assertSame(SubscriptionPayment::RENEWAL, SubscriptionPayment::where('iyzico_payment_id', 'pay-new-card')->sole()->type);

        // Planlı tekrar deneme artık yapılmaz.
        $this->runOnDay(3);
        $this->assertCount(1, $this->iyzico->charges);
    }

    public function test_same_period_is_not_charged_twice_if_the_command_runs_again(): void
    {
        $this->runOnDay(0);
        $this->artisan('subscriptions:charge-due');

        $this->assertCount(1, $this->iyzico->charges);
    }

    public function test_initial_payment_does_not_block_the_first_renewal(): void
    {
        // Önceki sürümde ilk ödeme kaydı "bu dönem zaten ödendi" sayılıyordu.
        SubscriptionPayment::create([
            'subscription_id' => $this->subscription->id,
            'client_id' => $this->subscription->client_id,
            'amount' => 990,
            'status' => 'succeeded',
            'type' => SubscriptionPayment::INITIAL,
            'conversation_id' => 'chk-initial',
            'paid_at' => now(),
        ]);

        $this->runOnDay(0);

        $this->assertCount(1, $this->iyzico->charges);
    }
}
