<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_name' => $this->faker->company(),
            'website_url' => $this->faker->url(),
            'sector' => $this->faker->randomElement([
                'E-ticaret', 'Emlak', 'Sağlık', 'Eğitim', 'Restoran', 'Hukuk', 'Danışmanlık',
            ]),
            'description' => $this->faker->realText(200),
            'social_links' => [
                'instagram' => 'https://instagram.com/'.$this->faker->userName(),
            ],
        ];
    }
}
