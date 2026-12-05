<?php

namespace Tests\Feature\Billing;

use App\Models\Bot;
use App\Models\Client;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * B1 + Faz 3.3 iptal: iptal dönem sonuna planlanır (cancel_scheduled),
 * dönem bitmeden geri alınabilir, isteğe bağlı neden kaydedilir; dönem
 * bitince `canceled` olur, botlar duraklar, panel plan seçimine yönlendirir.
 */
class SubscriptionCancellationTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private User $user;

    private Subscription $subscription;

    private Bot $bot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::factory()->withBillingProfile()->create();
        $this->user = User::factory()->forClient($this->client)->create();
        $this->subscription = Subscription::factory()->for($this->client)->withCard()->create([
            'current_period_starts_at' => now()->subDays(20),
            'current_period_ends_at' => now()->addDays(10),
        ]);
        $this->bot = Bot::factory()->for($this->client)->create(['is_active' => true]);
    }

    public function test_cancel_is_scheduled_for_period_end_with_an_optional_reason(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'), [
            'reason' => 'too_expensive',
            'reason_note' => 'Bütçemiz kısıldı.',
        ])->assertRedirect(route('panel.subscription.show'));

        $subscription = $this->subscription->fresh();
        $this->assertSame(Subscription::CANCEL_SCHEDULED, $subscription->status);
        $this->assertSame('Fiyat yüksek — Bütçemiz kısıldı.', $subscription->cancellation_reason);
        $this->assertNotNull($subscription->cancel_requested_at);

        // Dönem bitmeden: hizmet sürüyor.
        $this->artisan('subscriptions:expire-canceled')->assertSuccessful();
        $this->assertSame(Subscription::CANCEL_SCHEDULED, $subscription->fresh()->status);
        $this->assertTrue($this->bot->fresh()->is_active);
        $this->actingAs($this->user)->get(route('panel.dashboard'))->assertOk();
    }

    public function test_reason_is_optional(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'))
            ->assertRedirect(route('panel.subscription.show'));

        $this->assertSame(Subscription::CANCEL_SCHEDULED, $this->subscription->fresh()->status);
        $this->assertNull($this->subscription->fresh()->cancellation_reason);
    }

    public function test_unknown_reason_is_rejected(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'), ['reason' => 'hack'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(Subscription::ACTIVE, $this->subscription->fresh()->status);
    }

    public function test_cancellation_can_be_undone_before_the_period_ends(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'), ['reason' => 'temporary']);
        $this->travel(5)->days();

        $this->actingAs($this->user)->post(route('panel.subscription.resume'))
            ->assertRedirect(route('panel.subscription.show'))
            ->assertSessionHas('status');

        $subscription = $this->subscription->fresh();
        $this->assertSame(Subscription::ACTIVE, $subscription->status);
        $this->assertNull($subscription->cancellation_reason);
        $this->assertNull($subscription->cancel_requested_at);

        // Geri alınan abonelik dönem sonunda kapanmaz, yenilemeye girer.
        $this->travel(6)->days();
        $this->artisan('subscriptions:expire-canceled')->assertSuccessful();
        $this->assertSame(Subscription::ACTIVE, $this->subscription->fresh()->status);
    }

    public function test_cancellation_cannot_be_undone_after_the_period_ends(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'));
        $this->travel(11)->days();

        $this->actingAs($this->user)->post(route('panel.subscription.resume'))
            ->assertRedirect(route('panel.subscription.checkout'));

        $this->assertSame(Subscription::CANCEL_SCHEDULED, $this->subscription->fresh()->status);
    }

    public function test_canceled_subscription_ends_at_period_end_and_pauses_bots(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'));

        $this->travel(11)->days();
        $this->artisan('subscriptions:expire-canceled')->assertSuccessful();

        $subscription = $this->subscription->fresh();
        $this->assertSame(Subscription::CANCELED, $subscription->status);
        $this->assertNotNull($subscription->canceled_at);
        $this->assertFalse($this->bot->fresh()->is_active);
        $this->assertNotNull($this->bot->fresh()->paused_at);
        $this->actingAs($this->user)->get(route('panel.dashboard'))
            ->assertRedirect(route('panel.subscription.checkout'));
    }

    public function test_lapsed_cancellation_is_inactive_even_before_the_command_runs(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'));
        $this->travel(11)->days();

        $this->assertFalse($this->subscription->fresh()->isActive());
        $this->assertFalse($this->client->fresh()->hasActiveSubscription());
        $this->actingAs($this->user)->get(route('panel.dashboard'))
            ->assertRedirect(route('panel.subscription.checkout'));
    }

    public function test_command_ignores_subscriptions_that_were_not_canceled(): void
    {
        $this->travel(11)->days();

        // Dönemi bitmiş ama iptal edilmemiş abonelik yenileme komutunun işi.
        $this->artisan('subscriptions:expire-canceled')->assertSuccessful();

        $this->assertSame(Subscription::ACTIVE, $this->subscription->fresh()->status);
        $this->assertTrue($this->bot->fresh()->is_active);
    }

    public function test_only_an_active_subscription_can_be_canceled(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'));

        // İkinci iptal: zaten planlanmış.
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'))
            ->assertSessionHas('error');

        $this->assertSame(Subscription::CANCEL_SCHEDULED, $this->subscription->fresh()->status);
    }

    public function test_canceled_subscription_is_not_charged_at_period_end(): void
    {
        $this->actingAs($this->user)->post(route('panel.subscription.cancel'));
        $this->travel(11)->days();

        $iyzico = FakeIyzicoGateway::install($this->app);
        $this->artisan('subscriptions:charge-due')->assertSuccessful();

        $this->assertSame([], $iyzico->charges);
    }

    public function test_command_is_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('subscriptions:expire-canceled')
            ->assertSuccessful();
    }
}
