<?php

namespace Tests\Feature\Billing;

use App\Models\Bot;
use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\InvalidSubscriptionTransition;
use App\Services\Billing\SubscriptionLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Concerns\CreatesCheckouts;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * Faz 3.2: durum geçişleri tek serviste. Model servis dışından gelen
 * durum yazımını reddeder; yasak geçişler hata verir; abonelik dönünce
 * yalnızca abonelik yüzünden duraklatılmış ve banlanmamış botlar açılır.
 */
class SubscriptionLifecycleTest extends TestCase
{
    use CreatesCheckouts, RefreshDatabase;

    private SubscriptionLifecycle $lifecycle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lifecycle = app(SubscriptionLifecycle::class);
    }

    public function test_status_cannot_be_written_outside_the_lifecycle(): void
    {
        $subscription = Subscription::factory()->create();

        $this->expectException(LogicException::class);
        $subscription->forceFill(['status' => Subscription::CANCELED])->save();
    }

    public function test_status_is_not_mass_assignable(): void
    {
        $subscription = Subscription::factory()->create();

        $subscription->update(['status' => Subscription::CANCELED]);

        $this->assertSame(Subscription::ACTIVE, $subscription->fresh()->status);
    }

    public function test_forbidden_transitions_throw(): void
    {
        $trial = Subscription::factory()->trialing()->create();

        $this->expectException(InvalidSubscriptionTransition::class);
        $this->lifecycle->scheduleCancellation($trial);
    }

    public function test_expired_trial_cannot_be_canceled_or_resumed(): void
    {
        $subscription = Subscription::factory()->trialing(now()->subDay())->create();
        $this->lifecycle->expireTrial($subscription);

        $this->assertFalse($this->lifecycle->canTransition($subscription, Subscription::CANCEL_SCHEDULED));
        $this->expectException(InvalidSubscriptionTransition::class);
        $this->lifecycle->resume($subscription);
    }

    public function test_start_trial_does_not_create_a_second_subscription(): void
    {
        $client = Client::factory()->create();

        $first = $this->lifecycle->startTrial($client);
        $second = $this->lifecycle->startTrial($client->fresh());

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Subscription::where('client_id', $client->id)->count());
    }

    public function test_successful_payment_resumes_paused_bots_but_not_banned_or_manually_stopped_ones(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $subscription = Subscription::factory()->for($client)->withCard()->create([
            'current_period_ends_at' => now()->subHour(),
        ]);
        $paused = Bot::factory()->for($client)->create(['is_active' => true]);
        $banned = Bot::factory()->for($client)->create(['is_active' => true]);
        $stoppedByUser = Bot::factory()->for($client)->create(['is_active' => false]);

        // Yenileme başarısız: past_due, aktif botlar duraklar.
        FakeIyzicoGateway::install($this->app)->chargeFails('Yetersiz bakiye');
        $this->artisan('subscriptions:charge-due')->assertSuccessful();
        $this->assertSame(Subscription::PAST_DUE, $subscription->fresh()->status);
        $this->assertFalse($paused->fresh()->is_active);
        $this->assertNotNull($paused->fresh()->paused_at);
        $this->assertNull($stoppedByUser->fresh()->paused_at);

        // Duraklatılmışken superadmin bir botu banlar.
        $banned->forceFill(['banned_at' => now()])->save();

        // Ödeme sayfasından başarılı ödeme.
        $plan = Plan::factory()->create();
        $this->pendingCheckout($subscription, $plan);
        FakeIyzicoGateway::install($this->app)->checkoutSucceeds('tok');
        $this->post(route('subscription.callback'), ['token' => 'tok'])->assertOk();

        $this->assertSame(Subscription::ACTIVE, $subscription->fresh()->status);
        $this->assertTrue($paused->fresh()->is_active);
        $this->assertNull($paused->fresh()->paused_at);
        $this->assertFalse($banned->fresh()->is_active);
        $this->assertNull($banned->fresh()->paused_at);
        $this->assertFalse($stoppedByUser->fresh()->is_active);
    }

    public function test_successful_renewal_after_past_due_resumes_bots(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $subscription = Subscription::factory()->for($client)->withCard()->create([
            'current_period_ends_at' => now()->subHour(),
        ]);
        $bot = Bot::factory()->for($client)->create(['is_active' => true]);

        FakeIyzicoGateway::install($this->app)->chargeFails();
        $this->artisan('subscriptions:charge-due');
        $this->assertFalse($bot->fresh()->is_active);

        $this->travel(1)->days();
        FakeIyzicoGateway::install($this->app)->chargeSucceeds('renew-2');
        $this->artisan('subscriptions:charge-due');

        $this->assertSame(Subscription::ACTIVE, $subscription->fresh()->status);
        $this->assertTrue($bot->fresh()->is_active);
    }

    public function test_bot_turned_off_by_the_user_while_paused_stays_off(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        $subscription = Subscription::factory()->for($client)->withCard()->create();
        $bot = Bot::factory()->for($client)->create(['is_active' => true]);

        $this->actingAs($user)->post(route('panel.subscription.cancel'));
        $this->lifecycle->endCanceled(tap($subscription->fresh(), fn ($s) => $s->current_period_ends_at = now()->subMinute()));
        $this->assertNotNull($bot->fresh()->paused_at);

        // Kullanıcı "kapalı kalsın" der (toggle kapatır, paused_at temizlenir).
        $bot->forceFill(['paused_at' => null])->save();

        $plan = Plan::factory()->create();
        $this->pendingCheckout($subscription, $plan);
        FakeIyzicoGateway::install($this->app)->checkoutSucceeds('tok');
        $this->post(route('subscription.callback'), ['token' => 'tok'])->assertOk();

        $this->assertFalse($bot->fresh()->is_active);
    }
}
