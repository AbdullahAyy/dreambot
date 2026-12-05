<?php

namespace Tests\Feature\Billing;

use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Billing\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * B5 (Faz 3.3): upgrade hemen ve kalan süre mahsup edilerek, downgrade
 * dönem sonunda. Aylık ↔ yıllık geçişler aynı kurala uyar.
 * Hesap: docs/architecture.md → "Fiyat kilidi ve plan değişikliği".
 */
class PlanChangeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Plan $basic;

    private Plan $pro;

    private Subscription $subscription;

    private FakeIyzicoGateway $iyzico;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(12, 0));

        $client = Client::factory()->withBillingProfile()->create();
        $this->user = User::factory()->forClient($client)->create();
        $this->basic = Plan::factory()->create(['monthly_price' => 900, 'yearly_price' => 9000]);
        $this->pro = Plan::factory()->create(['monthly_price' => 1800, 'yearly_price' => 18000]);

        // 1 Aralık 12:00'de başlamış aylık Basic: dönem 31 gün.
        $this->subscription = Subscription::factory()->for($client)->withCard()->create([
            'plan_id' => $this->basic->id,
            'billing_period' => 'monthly',
            'price' => 900,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonthNoOverflow(),
        ]);
        $this->iyzico = FakeIyzicoGateway::install($this->app);
    }

    private function change(Plan $plan, string $period)
    {
        return $this->actingAs($this->user)->post(route('panel.subscription.change.store'), [
            'plan_id' => $plan->id,
            'billing_period' => $period,
        ]);
    }

    public function test_upgrade_mid_period_charges_the_prorated_difference_and_starts_a_new_period(): void
    {
        $this->travel(10)->days(); // 31 günlük dönemin 21 günü kaldı

        // Kalan değer: 900 × 21/31 = 609.68; fark: 1800 − 609.68 = 1190.32
        $this->actingAs($this->user)
            ->get(route('panel.subscription.change', ['plan_id' => $this->pro->id, 'billing_period' => 'monthly']))
            ->assertOk()
            ->assertSee('609,68₺')
            ->assertSee('1.190,32₺');

        $this->change($this->pro, 'monthly')->assertRedirect(route('panel.subscription.show'))->assertSessionHas('status');

        $this->assertSame(1190.32, $this->iyzico->charges[0]['amount']);
        $this->assertSame($this->pro->id, $this->iyzico->charges[0]['plan_id']);

        $subscription = $this->subscription->fresh();
        $this->assertSame($this->pro->id, $subscription->plan_id);
        $this->assertSame('1800.00', $subscription->price);
        $this->assertTrue($subscription->current_period_starts_at->equalTo(now()));
        $this->assertTrue($subscription->current_period_ends_at->equalTo(now()->addMonthNoOverflow()));
        $this->assertSame(SubscriptionPayment::UPGRADE, SubscriptionPayment::sole()->type);
    }

    public function test_downgrade_takes_effect_at_period_end_without_charging_today(): void
    {
        // Pro'daki abone Basic'e düşüyor.
        $this->subscription->forceFill(['plan_id' => $this->pro->id, 'price' => 1800])->save();
        $periodEnd = $this->subscription->current_period_ends_at;
        $this->travel(10)->days();

        $this->change($this->basic, 'monthly')->assertSessionHas('status');

        $this->assertSame([], $this->iyzico->charges);
        $subscription = $this->subscription->fresh();
        $this->assertSame($this->pro->id, $subscription->plan_id);
        $this->assertSame($this->basic->id, $subscription->pending_plan_id);

        // Dönem sonunda yenileme yeni planın fiyatıyla.
        $this->travelTo($periodEnd->copy()->addMinute());
        $this->artisan('subscriptions:charge-due');

        $this->assertSame(900.0, $this->iyzico->charges[0]['amount']);
        $subscription->refresh();
        $this->assertSame($this->basic->id, $subscription->plan_id);
        $this->assertSame('900.00', $subscription->price);
        $this->assertNull($subscription->pending_plan_id);
    }

    public function test_scheduled_downgrade_can_be_cancelled(): void
    {
        $this->subscription->forceFill(['plan_id' => $this->pro->id, 'price' => 1800])->save();
        $this->change($this->basic, 'monthly');

        $this->actingAs($this->user)->delete(route('panel.subscription.change.cancel'))->assertSessionHas('status');

        $this->assertNull($this->subscription->fresh()->pending_plan_id);
    }

    public function test_monthly_to_yearly_is_an_immediate_upgrade_with_credit(): void
    {
        $this->travel(10)->days();

        $this->change($this->basic, 'yearly');

        // 9000 − 609.68
        $this->assertSame(8390.32, $this->iyzico->charges[0]['amount']);
        $subscription = $this->subscription->fresh();
        $this->assertSame('yearly', $subscription->billing_period);
        $this->assertTrue($subscription->current_period_ends_at->equalTo(now()->addMonthsNoOverflow(12)));
    }

    public function test_yearly_to_monthly_is_a_downgrade_at_period_end(): void
    {
        $this->subscription->forceFill([
            'billing_period' => 'yearly',
            'price' => 9000,
            'current_period_ends_at' => now()->addMonthsNoOverflow(12),
        ])->save();

        $this->change($this->basic, 'monthly');

        $this->assertSame([], $this->iyzico->charges);
        $subscription = $this->subscription->fresh();
        $this->assertSame('yearly', $subscription->billing_period);
        $this->assertSame('monthly', $subscription->pending_billing_period);
    }

    public function test_leftover_credit_is_kept_and_used_at_renewal(): void
    {
        // Yıllık Basic (9000), 6 ay kalmışken aylık Pro'ya (1800) upgrade.
        $this->subscription->forceFill([
            'billing_period' => 'yearly',
            'price' => 9000,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonthsNoOverflow(12),
        ])->save();
        $this->travelTo(now()->addMonthsNoOverflow(6));

        $unused = app(Pricing::class)->unusedValue($this->subscription->fresh());
        $this->change($this->pro, 'monthly');

        $this->assertSame([], $this->iyzico->charges); // kalan değer yeni fiyatı karşılıyor
        $subscription = $this->subscription->fresh();
        $this->assertSame($this->pro->id, $subscription->plan_id);
        $this->assertEqualsWithDelta($unused - 1800, (float) $subscription->credit_balance, 0.01);

        // Sonraki yenileme krediden karşılanır.
        $this->travelTo($subscription->current_period_ends_at->copy()->addMinute());
        $this->artisan('subscriptions:charge-due');

        $this->assertSame([], $this->iyzico->charges);
        $this->assertEqualsWithDelta($unused - 3600, (float) $subscription->fresh()->credit_balance, 0.01);
    }

    public function test_failed_upgrade_charge_leaves_the_subscription_unchanged(): void
    {
        $this->iyzico->chargeFails('Yetersiz bakiye');

        $this->change($this->pro, 'monthly')->assertSessionHas('error', 'Ödeme alınamadı: Yetersiz bakiye');

        $subscription = $this->subscription->fresh();
        $this->assertSame($this->basic->id, $subscription->plan_id);
        $this->assertSame(Subscription::ACTIVE, $subscription->status);
        $this->assertSame('failed', SubscriptionPayment::sole()->status);
    }

    public function test_upgrade_clears_a_scheduled_downgrade_and_price_notice(): void
    {
        $this->subscription->forceFill([
            'next_price' => 1000,
            'next_price_applies_from' => now()->addDays(30),
        ])->save();

        $this->change($this->pro, 'monthly');

        $subscription = $this->subscription->fresh();
        $this->assertNull($subscription->next_price);
        $this->assertNull($subscription->pending_plan_id);
    }

    public function test_checkout_page_offers_plan_change_to_active_subscribers(): void
    {
        $this->actingAs($this->user)->get(route('panel.subscription.checkout'))
            ->assertOk()
            ->assertSee('Bu plana geç');
    }
}
