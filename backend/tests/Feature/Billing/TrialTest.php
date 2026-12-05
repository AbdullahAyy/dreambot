<?php

namespace Tests\Feature\Billing;

use App\Mail\Billing\TrialEndingMail;
use App\Models\Bot;
use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesCheckouts;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * K6 / B3 (yol-haritasi.md Faz 3.3): kayıt → profil → doğrudan panel;
 * kartsız 14 günlük deneme, bitmeden 3 ve 1 gün önce e-posta, bitince
 * botlar duraklar ve panel plan seçimine yönlendirir.
 */
class TrialTest extends TestCase
{
    use CreatesCheckouts, RefreshDatabase;

    private function profilePayload(): array
    {
        return [
            'company_name' => 'Deneme Ltd',
            'billing_type' => 'company',
            'legal_name' => 'Deneme Ltd. Şti.',
            'tax_number' => '1234567890',
            'tax_office' => 'Kadıköy',
            'billing_address' => 'Örnek Mah. No: 1',
            'billing_city' => 'İstanbul',
            'billing_district' => 'Kadıköy',
            'billing_postal_code' => '34710',
            'billing_phone' => '0532 123 45 67',
        ];
    }

    public function test_registration_starts_a_14_day_trial_without_a_card(): void
    {
        $this->post('/register', [
            'company_name' => 'Deneme Ltd',
            'name' => 'Ayşe',
            'email' => 'ayse@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $subscription = User::where('email', 'ayse@example.com')->first()->client->subscription;

        $this->assertSame(Subscription::TRIALING, $subscription->status);
        $this->assertTrue($subscription->trial_ends_at->between(now()->addDays(14)->subMinute(), now()->addDays(14)->addMinute()));
        $this->assertNull($subscription->card_token);
        $this->assertTrue($subscription->isActive());
    }

    public function test_after_the_profile_the_user_goes_straight_to_the_panel(): void
    {
        $this->post('/register', [
            'company_name' => 'Deneme Ltd',
            'name' => 'Ayşe',
            'email' => 'ayse@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        $user = User::where('email', 'ayse@example.com')->first();
        $user->forceFill(['email_verified_at' => now()])->save();

        // Profil eksik: 1. adıma.
        $this->actingAs($user)->get(route('panel.dashboard'))->assertRedirect(route('panel.profile.edit'));

        $this->actingAs($user)->patch(route('panel.profile.update'), $this->profilePayload())
            ->assertRedirect(route('panel.dashboard'));

        $this->actingAs($user)->get(route('panel.dashboard'))
            ->assertOk()
            ->assertSee('Ücretsiz deneme: 14 gün kaldı');
    }

    public function test_reminders_are_sent_three_days_and_one_day_before_the_end_once_each(): void
    {
        Mail::fake();
        $client = Client::factory()->withBillingProfile()->create();
        $owner = User::factory()->forClient($client)->create();
        Subscription::factory()->for($client)->trialing(now()->addDays(14))->create();

        $this->artisan('subscriptions:process-trials');
        Mail::assertNothingQueued();

        $this->travelTo(now()->addDays(11)->addHour()); // bitişe 3 günden az
        $this->artisan('subscriptions:process-trials');
        $this->artisan('subscriptions:process-trials');
        Mail::assertQueued(TrialEndingMail::class, 1);
        Mail::assertQueued(TrialEndingMail::class, fn (TrialEndingMail $mail) => $mail->hasTo($owner->email));

        $this->travel(2)->days(); // bitişe 1 günden az
        $this->artisan('subscriptions:process-trials');
        $this->artisan('subscriptions:process-trials');
        Mail::assertQueued(TrialEndingMail::class, 2);
    }

    public function test_trial_end_pauses_bots_and_sends_the_panel_to_plan_selection(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        $subscription = Subscription::factory()->for($client)->trialing(now()->addDays(14))->create();
        $bot = Bot::factory()->for($client)->create(['is_active' => true]);

        $this->actingAs($user)->get(route('panel.dashboard'))->assertOk();

        $this->travelTo(now()->addDays(14)->addMinute());

        // Komut çalışmadan da panel kapalı.
        $this->actingAs($user)->get(route('panel.dashboard'))->assertRedirect(route('panel.subscription.checkout'));

        $this->artisan('subscriptions:process-trials')->assertSuccessful();

        $this->assertSame(Subscription::EXPIRED, $subscription->fresh()->status);
        $this->assertFalse($bot->fresh()->is_active);
        $this->assertNotNull($bot->fresh()->paused_at);
        $this->actingAs($user)->get(route('panel.subscription.checkout'))->assertOk();
    }

    public function test_paying_during_the_trial_keeps_the_remaining_trial_days(): void
    {
        $this->freezeSecond();
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        $subscription = Subscription::factory()->for($client)->trialing(now()->addDays(10))->create();
        $plan = Plan::factory()->create(['monthly_price' => 990]);
        $iyzico = FakeIyzicoGateway::install($this->app);
        $this->pendingCheckout($subscription, $plan);
        $iyzico->checkoutSucceeds('tok');

        $this->actingAs($user)->post(route('subscription.callback'), ['token' => 'tok'])->assertOk();

        $subscription->refresh();
        $this->assertSame(Subscription::ACTIVE, $subscription->status);
        $this->assertTrue($subscription->current_period_ends_at->equalTo(now()->addDays(10)->addMonthNoOverflow()));
        $this->assertSame('990.00', $subscription->price);
    }

    public function test_paying_after_the_trial_expired_reactivates_paused_bots(): void
    {
        $this->freezeSecond();
        $client = Client::factory()->withBillingProfile()->create();
        $subscription = Subscription::factory()->for($client)->trialing(now()->addDays(14))->create();
        $bot = Bot::factory()->for($client)->create(['is_active' => true]);
        $plan = Plan::factory()->create(['yearly_price' => 9900]);

        $this->travel(15)->days();
        $this->artisan('subscriptions:process-trials');
        $this->assertFalse($bot->fresh()->is_active);

        $this->pendingCheckout($subscription, $plan, 'yearly');
        FakeIyzicoGateway::install($this->app)->checkoutSucceeds('tok');
        $this->post(route('subscription.callback'), ['token' => 'tok'])->assertOk();

        $subscription->refresh();
        $this->assertSame(Subscription::ACTIVE, $subscription->status);
        $this->assertTrue($subscription->current_period_ends_at->equalTo(now()->addMonthsNoOverflow(12)));
        $this->assertTrue($bot->fresh()->is_active);
        $this->assertNull($bot->fresh()->paused_at);
    }

    public function test_an_expired_trial_does_not_restart(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        Subscription::factory()->for($client)->trialing(now()->subDay())->create();
        $this->artisan('subscriptions:process-trials');

        $this->actingAs($user)->get(route('panel.dashboard'))->assertRedirect(route('panel.subscription.checkout'));
        $this->assertSame(1, Subscription::where('client_id', $client->id)->count());
        $this->assertSame(Subscription::EXPIRED, $client->fresh()->subscription->status);
    }

    public function test_accounts_created_before_trials_get_one_on_first_visit(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();

        $this->actingAs($user)->get(route('panel.dashboard'))->assertOk();

        $this->assertSame(Subscription::TRIALING, $client->fresh()->subscription->status);
    }

    public function test_trial_command_is_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('subscriptions:process-trials')
            ->assertSuccessful();
    }
}
