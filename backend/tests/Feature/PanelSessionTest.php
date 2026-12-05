<?php

namespace Tests\Feature;

use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\Client;
use App\Models\Offer;
use App\Models\Question;
use App\Models\QuestionFlow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_their_own_sessions_list(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();
        $session = ChatSession::factory()->for($bot)->completed()->create();

        $response = $this->actingAs($user)->get(route('panel.sessions.index'));

        $response->assertOk();
        $response->assertSee('#'.$session->id);
    }

    public function test_user_can_view_their_own_session_detail_with_answers_and_offer(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();
        $flow = QuestionFlow::factory()->for($bot)->create();
        $question = Question::factory()->for($flow, 'flow')->create([
            'order' => 1,
            'question_text' => 'Bütçeniz nedir?',
            'type' => 'text',
        ]);
        $session = ChatSession::factory()->for($bot)->completed()->create(['flow_id' => $flow->id]);
        $session->answers()->create([
            'question_id' => $question->id,
            'answer_value' => '10.000₺',
            'answered_at' => now(),
        ]);
        Offer::create([
            'chat_session_id' => $session->id,
            'ai_raw_response' => json_encode(['subject' => 'Teklifiniz Hazır', 'price_range' => '10.000₺']),
            'offer_html' => '<p>Merhaba, teklifiniz ektedir.</p>',
            'email_status' => 'sent',
            'sent_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('panel.sessions.show', $session));

        $response->assertOk();
        $response->assertSee('Bütçeniz nedir?');
        $response->assertSee('10.000₺');
        $response->assertSee('Teklifiniz Hazır');
        $response->assertSee('Gönderildi');
    }

    public function test_user_cannot_view_another_clients_session(): void
    {
        $clientA = Client::factory()->onboarded()->create();
        $clientB = Client::factory()->onboarded()->create();
        $botB = Bot::factory()->for($clientB)->create();
        $userA = User::factory()->forClient($clientA)->create();
        $session = ChatSession::factory()->for($botB)->create();

        $response = $this->actingAs($userA)->get(route('panel.sessions.show', $session));

        $response->assertForbidden();
    }

    public function test_superadmin_cannot_access_panel_sessions_route(): void
    {
        // panel.* rotaları reports/dashboard ile aynı şekilde sadece role:user
        // içindir — superadmin kendi ayrı superadmin.* panelini kullanır.
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $superadmin = User::factory()->superadmin()->create();
        $session = ChatSession::factory()->for($bot)->create();

        $response = $this->actingAs($superadmin)->get(route('panel.sessions.show', $session));

        $response->assertForbidden();
    }
}
