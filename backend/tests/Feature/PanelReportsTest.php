<?php

namespace Tests\Feature;

use App\Models\Bot;
use App\Models\Client;
use App\Models\Question;
use App\Models\QuestionFlow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_a_bot_sees_empty_state(): void
    {
        $client = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->get(route('panel.reports.index'));

        $response->assertOk();
        $response->assertSee('Bot bilgisi bulunamadı');
    }

    public function test_user_with_bot_sees_funnel_and_question_breakdown(): void
    {
        $client = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($client)->create();
        $bot = Bot::factory()->for($client)->create();
        $flow = QuestionFlow::factory()->for($bot)->create();
        Question::factory()->for($flow, 'flow')->singleChoice(['A', 'B'])->create([
            'order' => 1,
            'question_text' => 'Hangi paketi tercih edersiniz?',
        ]);

        $response = $this->actingAs($user)->get(route('panel.reports.index'));

        $response->assertOk();
        $response->assertSee('Hangi paketi tercih edersiniz?');
    }
}
