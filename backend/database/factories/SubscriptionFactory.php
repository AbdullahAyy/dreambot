<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'plan' => 'ajans',
            'plan_id' => Plan::factory()->state(['name' => 'Ajans']),
            'billing_period' => 'monthly',
            'status' => 'active',
            'price' => 990,
            'current_period_starts_at' => now()->startOfMonth(),
            'current_period_ends_at' => now()->addMonthNoOverflow()->startOfMonth(),
        ];
    }

    public function withCard(): static
    {
        return $this->state(fn () => [
            'card_brand' => 'mastercard',
            'card_last4' => '4321',
            'card_exp_month' => 12,
            'card_exp_year' => now()->year + 2,
            'card_token' => 'test-card-token',
            'card_user_key' => 'test-card-user-key',
        ]);
    }

    public function yearly(): static
    {
        return $this->state(fn () => [
            'billing_period' => 'yearly',
        ]);
    }

    /** Kayıtta açılan kartsız deneme (K6): plan ve kart yok. */
    public function trialing(?\DateTimeInterface $endsAt = null): static
    {
        return $this->state(fn () => [
            'status' => Subscription::TRIALING,
            'trial_ends_at' => $endsAt ?? now()->addDays(14),
            'plan' => null,
            'plan_id' => null,
            'billing_period' => null,
            'price' => null,
            'current_period_starts_at' => null,
            'current_period_ends_at' => null,
            'card_brand' => null,
            'card_last4' => null,
            'card_exp_month' => null,
            'card_exp_year' => null,
            'card_token' => null,
            'card_user_key' => null,
        ]);
    }

    public function cancelScheduled(): static
    {
        return $this->state(fn () => [
            'status' => Subscription::CANCEL_SCHEDULED,
            'cancel_requested_at' => now(),
        ]);
    }
}
