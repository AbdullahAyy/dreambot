<?php

namespace Tests\Feature\Billing;

use App\Models\Client;
use App\Models\PaymentCheckout;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\Concerns\CreatesCheckouts;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * İlk abonelik senaryoları (Faz 3.5): başarılı, 3DS reddi ve ödeme alınıp
 * kayıt yazılamadığında Log::critical (yol-haritasi.md 3.3).
 */
class CheckoutFlowTest extends TestCase
{
    use CreatesCheckouts, RefreshDatabase;

    private User $user;

    private Subscription $subscription;

    private Plan $plan;

    private FakeIyzicoGateway $iyzico;

    protected function setUp(): void
    {
        parent::setUp();

        $client = Client::factory()->withBillingProfile()->create();
        $this->user = User::factory()->forClient($client)->create();
        $this->subscription = Subscription::factory()->for($client)->trialing()->create();
        $this->plan = Plan::factory()->create(['monthly_price' => 990, 'yearly_price' => 9900]);
        $this->iyzico = FakeIyzicoGateway::install($this->app);
    }

    public function test_starting_a_checkout_records_plan_period_and_amount(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('panel.subscription.checkout.start'), ['plan_id' => $this->plan->id, 'billing_period' => 'yearly'])
            ->assertOk()
            ->assertJsonPath('payment_page_url', 'https://sandbox-cpp.iyzipay.com/?token=fake-token-1');

        $checkout = PaymentCheckout::sole();
        $this->assertSame('fake-token-1', $checkout->token);
        $this->assertSame(PaymentCheckout::SUBSCRIBE, $checkout->purpose);
        $this->assertSame('yearly', $checkout->billing_period);
        $this->assertSame('9900.00', $checkout->amount);
        $this->assertSame(PaymentCheckout::PENDING, $checkout->status);
    }

    public function test_full_first_subscription_flow(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('panel.subscription.checkout.start'), ['plan_id' => $this->plan->id, 'billing_period' => 'monthly']);
        $this->iyzico->checkoutSucceeds('fake-token-1', 'pay-77');

        $this->post(route('subscription.callback'), ['token' => 'fake-token-1'])
            ->assertOk()
            ->assertSessionHas('status', 'Ödemeniz alındı, aboneliğiniz aktif.');

        $subscription = $this->subscription->fresh();
        $this->assertSame(Subscription::ACTIVE, $subscription->status);
        $this->assertSame($this->plan->id, $subscription->plan_id);
        $this->assertSame('990.00', $subscription->price);
        $payment = SubscriptionPayment::sole();
        $this->assertSame(SubscriptionPayment::INITIAL, $payment->type);
        $this->assertSame('pay-77', $payment->iyzico_payment_id);
    }

    public function test_price_paid_is_the_price_at_checkout_start_even_if_the_plan_changes_before_callback(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('panel.subscription.checkout.start'), ['plan_id' => $this->plan->id, 'billing_period' => 'monthly']);
        $this->plan->update(['monthly_price' => 1290]);
        $this->iyzico->checkoutSucceeds('fake-token-1');

        $this->post(route('subscription.callback'), ['token' => 'fake-token-1']);

        $this->assertSame('990.00', $this->subscription->fresh()->price);
    }

    public function test_3ds_rejection_keeps_the_trial_and_records_a_failed_payment(): void
    {
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutFails('tok', '3D Secure doğrulaması başarısız');

        $this->post(route('subscription.callback'), ['token' => 'tok'])
            ->assertOk()
            ->assertSessionHas('error', 'Ödeme başarısız oldu: 3D Secure doğrulaması başarısız');

        $this->assertSame(Subscription::TRIALING, $this->subscription->fresh()->status);
        $this->assertSame(PaymentCheckout::FAILED, PaymentCheckout::sole()->status);
        $this->assertSame('failed', SubscriptionPayment::sole()->status);
    }

    public function test_active_subscriber_cannot_start_a_second_checkout(): void
    {
        $subscription = Subscription::factory()->withCard()->create();
        $user = User::factory()->forClient($subscription->client)->create();
        $subscription->client->forceFill(Client::factory()->withBillingProfile()->raw())->save();

        $this->actingAs($user)
            ->postJson(route('panel.subscription.checkout.start'), ['plan_id' => $this->plan->id, 'billing_period' => 'monthly'])
            ->assertStatus(422);

        $this->assertSame([], $this->iyzico->checkouts);
    }

    public function test_log_critical_when_the_transaction_rolls_back_after_a_successful_payment(): void
    {
        Log::spy();
        $this->pendingCheckout($this->subscription, $this->plan);
        $this->iyzico->checkoutSucceeds('tok', 'pay-lost');

        // Ödeme kaydı yazıldıktan sonra beklenmedik bir hata.
        SubscriptionPayment::created(fn () => throw new RuntimeException('DB bağlantısı koptu'));

        $this->post(route('subscription.callback'), ['token' => 'tok'])
            ->assertOk()
            ->assertSessionHas('error');

        Log::shouldHaveReceived('critical')->once()->withArgs(function (string $message, array $context) {
            return $context['iyzico_payment_id'] === 'pay-lost'
                && $context['conversation_id'] === 'chk-'.$this->subscription->id.'-tok'
                && $context['via'] === 'callback';
        });
        $this->assertSame(0, SubscriptionPayment::count());
        $this->assertSame(Subscription::TRIALING, $this->subscription->fresh()->status);
        // Checkout hâlâ pending: webhook tekrar geldiğinde yeniden denenebilir.
        $this->assertSame(PaymentCheckout::PENDING, PaymentCheckout::sole()->status);
    }
}
