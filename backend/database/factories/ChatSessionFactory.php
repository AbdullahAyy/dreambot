<?php

namespace Database\Factories;

use App\Models\Bot;
use App\Models\ChatSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatSession>
 */
class ChatSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bot_id' => Bot::factory(),
            'flow_id' => null,
            'visitor_hash' => $this->faker->uuid(),
            'ip_hash' => hash('sha256', $this->faker->ipv4()),
            'started_at' => now(),
            'completed_at' => null,
            'status' => 'open',
            'last_question_id' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function abandoned(): static
    {
        return $this->state(fn () => [
            'status' => 'abandoned',
        ]);
    }
}
