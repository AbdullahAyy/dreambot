<?php

namespace Database\Factories;

use App\Models\ChatSession;
use App\Models\ChatSessionEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatSessionEvent>
 */
class ChatSessionEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'chat_session_id' => ChatSession::factory(),
            'event_type' => 'widget_opened',
            'meta' => null,
            'created_at' => now(),
        ];
    }
}
