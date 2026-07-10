<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'slug' => fake()->unique()->slug(2),
            'monthly_price' => 990,
            'yearly_price' => 9900,
            'features' => ['Özellik 1', 'Özellik 2'],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
