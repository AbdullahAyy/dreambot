<?php

namespace Database\Factories;

use App\Models\Bot;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Bot>
 */
class BotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => $this->faker->firstName().' Bot',
            'public_key' => Str::random(32),
            'domain' => $this->faker->domainName(),
            'is_active' => true,
            'mascot_image' => null,
            'theme_color' => $this->faker->hexColor(),
            'welcome_message' => 'Merhaba! Size özel bir teklif hazırlamak için birkaç soru soracağım.',
            'position' => 'bottom-right',
            'auto_open_seconds' => null,
            'email_signature' => null,
            'email_reply_to' => null,
        ];
    }
}
