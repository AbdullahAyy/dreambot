<?php

namespace Database\Factories;

use App\Models\Client;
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
            'status' => 'active',
            'price' => 990,
            'current_period_starts_at' => now()->startOfMonth(),
            'current_period_ends_at' => now()->addMonthNoOverflow()->startOfMonth(),
            'cancel_at_period_end' => false,
        ];
    }

    public function withCard(): static
    {
        return $this->state(fn () => [
            'card_brand' => 'mastercard',
            'card_last4' => '4321',
            'card_exp_month' => 12,
            'card_exp_year' => now()->year + 2,
        ]);
    }

    public function trialing(): static
    {
        return $this->state(fn () => [
            'status' => 'trialing',
            'plan' => 'baslangic',
            'price' => 0,
            'card_brand' => null,
            'card_last4' => null,
            'card_exp_month' => null,
            'card_exp_year' => null,
        ]);
    }
}
