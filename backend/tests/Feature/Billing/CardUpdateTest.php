<?php

namespace Tests\Feature\Billing;

use App\Models\Client;
use App\Models\PaymentCheckout;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * Kart güncelleme ekranı (Faz 3.3): aktif abonede 1 TL doğrulama
 * tahsilatı ile yeni kart kaydedilir ve tahsilat hemen iptal edilir.
 */
class CardUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Subscription $subscription;

    private FakeIyzicoGateway $iyzico;

    protected function setUp(): void
    {
        parent::setUp();

        $client = Client::factory()->withBillingProfile()->create();
        $this->user = User::factory()->forClient($client)->create();
        $this->subscription = Subscription::factory()->for($client)->withCard()->create([
            'current_period_ends_at' => now()->addDays(15),
        ]);
        $this->iyzico = FakeIyzicoGateway::install($this->app);
    }

    public function test_card_page_explains_the_verification_charge(): void
    {
        $this->actingAs($this->user)->get(route('panel.subscription.card'))
            ->assertOk()
            ->assertSee('•••• 4321')
            ->assertSee('1,00₺');
    }

    public function test_new_card_replaces_the_old_one_and_the_verification_is_refunded(): void
    {
        $periodEnd = $this->subscription->current_period_ends_at;

        $this->actingAs($this->user)->postJson(route('panel.subscription.card.start'))->assertOk();
        $this->assertSame(PaymentCheckout::CARD_UPDATE, $this->iyzico->checkouts[0]['purpose']);
        $this->assertSame(1.0, $this->iyzico->checkouts[0]['amount']);

        $this->iyzico->checkoutSucceeds('fake-token-1', 'pay-verify', '9999');
        $this->post(route('subscription.callback'), ['token' => 'fake-token-1'])
            ->assertOk()
            ->assertSessionHas('status', 'Kartınız güncellendi. Doğrulama için çekilen 1 TL iade edildi.');

        $subscription = $this->subscription->fresh();
        $this->assertSame('9999', $subscription->card_last4);
        $this->assertSame('card-token-9999', $subscription->card_token);
        $this->assertTrue($periodEnd->equalTo($subscription->current_period_ends_at));
        $this->assertSame([['payment_id' => 'pay-verify', 'conversation_id' => PaymentCheckout::sole()->conversation_id.'-cancel']], $this->iyzico->cancels);
        $this->assertSame('refunded', SubscriptionPayment::sole()->status);

        // Sonraki yenileme yeni karttan.
        $this->travelTo($periodEnd->copy()->addMinute());
        $this->artisan('subscriptions:charge-due');
        $this->assertCount(1, $this->iyzico->charges);
    }

    public function test_failed_refund_is_logged_for_manual_refund(): void
    {
        Log::spy();
        $this->iyzico->cancelSucceeds = false;

        $this->actingAs($this->user)->postJson(route('panel.subscription.card.start'));
        $this->iyzico->checkoutSucceeds('fake-token-1', 'pay-verify');
        $this->post(route('subscription.callback'), ['token' => 'fake-token-1']);

        Log::shouldHaveReceived('error')->withArgs(fn ($message, $context) => $context['iyzico_payment_id'] === 'pay-verify');
        $this->assertSame('4242', $this->subscription->fresh()->card_last4);
    }

    public function test_declined_new_card_keeps_the_old_card(): void
    {
        $this->actingAs($this->user)->postJson(route('panel.subscription.card.start'));
        $this->iyzico->checkoutFails('fake-token-1', 'Kart reddedildi');

        $this->post(route('subscription.callback'), ['token' => 'fake-token-1'])
            ->assertSessionHas('error');

        $this->assertSame('4321', $this->subscription->fresh()->card_last4);
        $this->assertSame([], $this->iyzico->cancels);
    }

    public function test_trial_users_are_sent_to_plan_selection(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        Subscription::factory()->for($client)->trialing()->create();

        $this->actingAs($user)->get(route('panel.subscription.card'))->assertRedirect(route('panel.subscription.checkout'));
    }
}
