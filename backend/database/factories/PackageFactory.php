<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => $this->faker->words(2, true),
            'price' => $this->faker->randomFloat(2, 500, 20000),
            'price_type' => 'fixed',
            'description' => $this->faker->sentence(),
            'features' => [$this->faker->words(2, true), $this->faker->words(2, true)],
            'delivery_time' => '1-2 hafta',
            'target_audience' => 'KOBİ',
        ];
    }
}
