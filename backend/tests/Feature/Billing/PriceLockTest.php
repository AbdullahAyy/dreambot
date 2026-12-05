<?php

namespace Tests\Feature\Billing;

use App\Mail\Billing\PriceChangeMail;
use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakeIyzicoGateway;
use Tests\TestCase;

/**
 * B6 (Faz 3.2): abone olunan fiyat abonelikte saklanır, yenilemeler o
 * fiyattan yapılır. Plan fiyatı artınca mevcut abonelere e-posta gider;
 * yeni fiyat bildirimden en az 30 gün sonraki ilk yenilemede uygulanır.
 */
class PriceLockTest extends TestCase
{
    use RefreshDatabase;

    private Plan $plan;

    private Subscription $subscription;

    private User $owner;

    private FakeIyzicoGateway $iyzico;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->freezeSecond();

        $client = Client::factory()->withBillingProfile()->create();
        $this->owner = User::factory()->forClient($client)->create();
        $this->plan = Plan::factory()->create(['monthly_price' => 990, 'yearly_price' => 9900]);
        $this->subscription = Subscription::factory()->for($client)->withCard()->create([
            'plan_id' => $this->plan->id,
            'price' => 990,
            'current_period_starts_at' => now()->subDays(20),
            'current_period_ends_at' => now()->addDays(10),
        ]);
        $this->iyzico = FakeIyzicoGateway::install($this->app);
    }

    private function renewAt(\DateTimeInterface $when): void
    {
        $this->travelTo($when);
        $this->artisan('subscriptions:charge-due')->assertSuccessful();
    }

    public function test_existing_subscriber_renews_at_the_old_price_inside_the_notice_window(): void
    {
        $this->plan->update(['monthly_price' => 1290]);

        Mail::assertQueued(PriceChangeMail::class, function (PriceChangeMail $mail) {
            return $mail->hasTo($this->owner->email)
                && $mail->oldPrice === 990.0
                && $mail->newPrice === 1290.0
                // İlk yenileme 10 gün sonra (<30): yeni fiyat bir sonrakinde, ~40. günde.
                && $mail->effectiveAt->equalTo(now()->addDays(10)->addMonthNoOverflow());
        });

        $this->renewAt(now()->addDays(10)->addMinute());

        $this->assertSame(990.0, $this->iyzico->charges[0]['amount']);
        $this->assertSame('990.00', $this->subscription->fresh()->price);
        $this->assertSame('1290.00', $this->subscription->fresh()->next_price);
    }

    public function test_new_price_applies_at_the_first_renewal_30_days_after_notice(): void
    {
        $this->plan->update(['monthly_price' => 1290]);

        $this->renewAt(now()->addDays(10)->addMinute());
        $this->renewAt($this->subscription->fresh()->current_period_ends_at->copy()->addMinute());

        $this->assertSame([990.0, 1290.0], array_column($this->iyzico->charges, 'amount'));
        $subscription = $this->subscription->fresh();
        $this->assertSame('1290.00', $subscription->price);
        $this->assertNull($subscription->next_price);
    }

    public function test_renewal_exactly_30_days_after_notice_uses_the_new_price(): void
    {
        $this->subscription->forceFill(['current_period_ends_at' => now()->addDays(30)])->save();
        $this->plan->update(['monthly_price' => 1290]);

        $this->renewAt(now()->addDays(30)->addMinute());

        $this->assertSame(1290.0, $this->iyzico->charges[0]['amount']);
    }

    public function test_price_decrease_applies_at_the_next_renewal(): void
    {
        $this->plan->update(['monthly_price' => 790]);

        Mail::assertQueued(PriceChangeMail::class, 1);
        $this->renewAt(now()->addDays(10)->addMinute());

        $this->assertSame(790.0, $this->iyzico->charges[0]['amount']);
    }

    public function test_other_billing_periods_and_plans_are_not_affected(): void
    {
        $this->plan->update(['yearly_price' => 12900]);
        Plan::factory()->create()->update(['monthly_price' => 1]);

        Mail::assertNothingQueued();
        $this->assertNull($this->subscription->fresh()->next_price);
    }

    public function test_renewal_ignores_the_current_plan_price_without_a_notice(): void
    {
        // Ör. fiyat doğrudan DB'de değişti (olay tetiklenmedi): abonelik yine kilitli fiyattan yenilenir.
        Plan::whereKey($this->plan->id)->update(['monthly_price' => 5000]);

        $this->renewAt(now()->addDays(10)->addMinute());

        $this->assertSame(990.0, $this->iyzico->charges[0]['amount']);
    }

    public function test_new_subscribers_pay_the_current_price(): void
    {
        $this->plan->update(['monthly_price' => 1290]);

        $this->assertSame(1290.0, $this->plan->fresh()->priceFor('monthly'));
    }
}
