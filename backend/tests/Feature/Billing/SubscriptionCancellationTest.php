<?php

namespace Tests\Feature\Billing;

use App\Models\Bot;
use App\Models\Client;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B1 (yol-haritasi.md Faz 1.4): iptal edilen abonelik dönem sonunda
 * `canceled` olur, botlar pasife çekilir, panel plan seçimine yönlendirir.
 */
class SubscriptionCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_canceled_subscription_ends_at_period_end_and_pauses_bots(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        $subscription = Subscription::factory()->for($client)->create([
            'current_period_starts_at' => now()->subDays(20),
            'current_period_ends_at' => now()->addDays(10),
        ]);
        $bot = Bot::factory()->for($client)->create(['is_active' => true]);

        $this->actingAs($user)->post(route('panel.subscription.cancel'))
            ->assertRedirect(route('panel.subscription.show'));

        // Dönem bitmeden: hâlâ aktif, panel açık, botlar çalışıyor.
        $this->artisan('subscriptions:expire-canceled')->assertSuccessful();
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertTrue($bot->fresh()->is_active);
        $this->actingAs($user)->get(route('panel.dashboard'))->assertOk();

        $this->travel(11)->days();

        $this->artisan('subscriptions:expire-canceled')->assertSuccessful();

        $this->assertSame('canceled', $subscription->fresh()->status);
        $this->assertFalse($bot->fresh()->is_active);
        $this->actingAs($user)->get(route('panel.dashboard'))
            ->assertRedirect(route('panel.subscription.checkout'));
    }

    public function test_lapsed_cancellation_is_inactive_even_before_the_command_runs(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        $subscription = Subscription::factory()->for($client)->create([
            'cancel_at_period_end' => true,
            'current_period_ends_at' => now()->subMinute(),
        ]);

        $this->assertFalse($subscription->isActive());
        $this->assertFalse($client->fresh()->hasActiveSubscription());
        $this->actingAs($user)->get(route('panel.dashboard'))
            ->assertRedirect(route('panel.subscription.checkout'));
    }

    public function test_command_ignores_subscriptions_that_were_not_canceled(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $subscription = Subscription::factory()->for($client)->create([
            'cancel_at_period_end' => false,
            'current_period_ends_at' => now()->subDay(),
        ]);
        $bot = Bot::factory()->for($client)->create(['is_active' => true]);

        // Dönemi bitmiş ama iptal edilmemiş abonelik yenileme komutunun işi.
        $this->artisan('subscriptions:expire-canceled')->assertSuccessful();

        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertTrue($bot->fresh()->is_active);
    }

    public function test_past_due_subscription_with_pending_cancel_is_also_ended(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $subscription = Subscription::factory()->for($client)->create([
            'status' => 'past_due',
            'cancel_at_period_end' => true,
            'current_period_ends_at' => now()->subDay(),
        ]);

        $this->artisan('subscriptions:expire-canceled')->assertSuccessful();

        $this->assertSame('canceled', $subscription->fresh()->status);
    }

    public function test_command_is_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('subscriptions:expire-canceled')
            ->assertSuccessful();
    }
}
