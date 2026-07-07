<?php

namespace Database\Factories;

use App\Models\ChatSession;
use App\Models\ChatSessionAnswer;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatSessionAnswer>
 */
class ChatSessionAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'chat_session_id' => ChatSession::factory(),
            'question_id' => Question::factory(),
            'answer_value' => $this->faker->word(),
            'answered_at' => now(),
        ];
    }
}
