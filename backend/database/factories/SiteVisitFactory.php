<?php

namespace Database\Factories;

use App\Models\Bot;
use App\Models\SiteVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteVisit>
 */
class SiteVisitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bot_id' => Bot::factory(),
            'page_url' => $this->faker->url(),
            'visited_at' => now(),
            'visitor_hash' => $this->faker->uuid(),
        ];
    }
}
