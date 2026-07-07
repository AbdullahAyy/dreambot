<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\QuestionFlow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'flow_id' => QuestionFlow::factory(),
            'order' => 1,
            'question_text' => $this->faker->sentence().'?',
            'type' => 'text',
            'options' => null,
            'next_logic' => null,
        ];
    }

    public function singleChoice(array $options): static
    {
        return $this->state(fn () => [
            'type' => 'single_choice',
            'options' => $options,
        ]);
    }

    public function multiChoice(array $options): static
    {
        return $this->state(fn () => [
            'type' => 'multi_choice',
            'options' => $options,
        ]);
    }
}
