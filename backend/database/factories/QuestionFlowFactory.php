<?php

namespace Database\Factories;

use App\Models\Bot;
use App\Models\QuestionFlow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionFlow>
 */
class QuestionFlowFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bot_id' => Bot::factory(),
            'version' => 1,
            'is_active' => true,
        ];
    }
}
