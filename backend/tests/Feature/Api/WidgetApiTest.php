<?php

namespace Tests\Feature\Api;

use App\Jobs\ProcessOfferJob;
use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class WidgetApiTest extends TestCase
{
    use RefreshDatabase;

    protected function makeBotWithFlow(array $botAttributes = []): Bot
    {
        $client = Client::factory()->create();
        $bot = Bot::factory()->for($client)->create([
            'domain' => null, // origin kontrolü bu testlerin odağı değil, bkz. test_domain_mismatch...
            ...$botAttributes,
        ]);

        $flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);

        $q3 = $flow->questions()->create([
            'order' => 3,
            'question_text' => 'Eklemek istediğiniz bir not var mı?',
            'type' => 'text',
        ]);
        $q2 = $flow->questions()->create([
            'order' => 2,
            'question_text' => 'İlgilendiğiniz ek özellikler (varsa)',
            'type' => 'multi_choice',
            'options' => ['SEO', 'E-ticaret'],
        ]);
        $flow->questions()->create([
            'order' => 1,
            'question_text' => 'Hangi hizmetle ilgileniyorsunuz?',
            'type' => 'single_choice',
            'options' => ['Web Sitesi', 'Mobil Uygulama'],
            'next_logic' => ['Web Sitesi' => $q3->id],
        ]);

        return $bot->refresh();
    }

    public function test_bot_info_endpoint_returns_widget_facing_fields(): void
    {
        $bot = $this->makeBotWithFlow([
            'name' => 'Demo Bot',
            'theme_color' => '#10b981',
            'position' => 'bottom-left',
            'auto_open_seconds' => 8,
        ]);

        $response = $this->getJson("/api/v1/bots/{$bot->public_key}");

        $response->assertOk()->assertJson([
            'name' => 'Demo Bot',
            'theme_color' => '#10b981',
            'welcome_message' => $bot->welcome_message,
            'mascot_image_url' => null,
            'position' => 'bottom-left',
            'auto_open_seconds' => 8,
        ]);
    }

    public function test_bot_info_endpoint_returns_configured_product_name(): void
    {
        config(['product.name' => 'Deneme Ürün']);
        $bot = $this->makeBotWithFlow();

        $this->getJson("/api/v1/bots/{$bot->public_key}")
            ->assertOk()
            ->assertJson(['product_name' => 'Deneme Ürün']);
    }

    public function test_bot_info_endpoint_404s_for_unknown_public_key(): void
    {
        $this->getJson('/api/v1/bots/does-not-exist')->assertNotFound();
    }

    public function test_bot_info_endpoint_404s_for_inactive_bot(): void
    {
        $bot = $this->makeBotWithFlow(['is_active' => false]);

        $this->getJson("/api/v1/bots/{$bot->public_key}")->assertNotFound();
    }

    public function test_origin_mismatch_is_rejected_when_bot_has_a_domain(): void
    {
        $bot = $this->makeBotWithFlow(['domain' => 'musteri-sitesi.com']);

        $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => 'https://baska-bir-site.com'])
            ->assertForbidden();

        $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => 'https://musteri-sitesi.com'])
            ->assertOk();
    }

    public function test_widget_own_cdn_origin_is_always_allowed_even_with_domain_mismatch(): void
    {
        config(['services.widget.url' => 'https://cdn.example.com']);

        $bot = $this->makeBotWithFlow(['domain' => 'musteri-sitesi.com']);

        // Widget'ın kendi iframe'i (React app) bot bilgisini/oturumu her zaman
        // kendi CDN origin'inden ister, müşteri sayfasının origin'inden değil
        // (bkz. BotOriginGuard docblock) — bu olmadan hiçbir bot açılamaz.
        $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => 'https://cdn.example.com'])
            ->assertOk();

        $this->postJson('/api/v1/sessions', [
            'bot_public_key' => $bot->public_key,
            'visitor_hash' => 'visitor-1',
        ], ['Origin' => 'https://cdn.example.com'])->assertOk();
    }

    public function test_starting_a_session_returns_the_first_question(): void
    {
        $bot = $this->makeBotWithFlow();

        $response = $this->postJson('/api/v1/sessions', [
            'bot_public_key' => $bot->public_key,
            'visitor_hash' => 'visitor-1',
        ]);

        $response->assertOk()->assertJson([
            'total_questions' => 3,
            'first_question' => ['order' => 1, 'type' => 'single_choice'],
        ]);

        $sessionId = $response->json('session_id');
        $this->assertDatabaseHas('chat_sessions', [
            'id' => $sessionId,
            'bot_id' => $bot->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('chat_session_events', [
            'chat_session_id' => $sessionId,
            'event_type' => 'widget_opened',
        ]);
    }

    public function test_starting_a_session_with_no_flow_returns_null_first_question(): void
    {
        $client = Client::factory()->create();
        $bot = Bot::factory()->for($client)->create(['domain' => null]);

        $response = $this->postJson('/api/v1/sessions', [
            'bot_public_key' => $bot->public_key,
            'visitor_hash' => 'visitor-1',
        ]);

        $response->assertOk()->assertJson(['first_question' => null, 'total_questions' => 0]);
    }

    public function test_honeypot_field_silently_skips_session_creation(): void
    {
        $bot = $this->makeBotWithFlow();

        $this->postJson('/api/v1/sessions', [
            'bot_public_key' => $bot->public_key,
            'visitor_hash' => 'visitor-1',
            'website' => 'http://spam-bot.example',
        ])->assertOk();

        $this->assertDatabaseCount('chat_sessions', 0);
    }

    public function test_explicit_next_logic_branch_skips_ahead(): void
    {
        $bot = $this->makeBotWithFlow();
        [$sessionId, $token] = $this->openWidgetSession($bot);
        $firstQuestionId = $bot->active_flow->questions->firstWhere('order', 1)->id;

        $response = $this->postJson("/api/v1/sessions/{$sessionId}/answers", [
            'session_token' => $token,
            'question_id' => $firstQuestionId,
            'answer_value' => 'Web Sitesi',
        ]);

        $response->assertOk()->assertJson([
            'next_question' => ['order' => 3, 'type' => 'text'],
            'progress' => ['current' => 3, 'total' => 3],
        ]);
        $this->assertDatabaseHas('chat_session_answers', [
            'chat_session_id' => $sessionId,
            'question_id' => $firstQuestionId,
            'answer_value' => 'Web Sitesi',
        ]);
        $this->assertDatabaseHas('chat_session_events', [
            'chat_session_id' => $sessionId,
            'event_type' => 'question_answered',
        ]);
    }

    public function test_no_matching_next_logic_falls_back_to_sequential_order(): void
    {
        $bot = $this->makeBotWithFlow();
        [$sessionId, $token] = $this->openWidgetSession($bot);
        $firstQuestionId = $bot->active_flow->questions->firstWhere('order', 1)->id;

        $response = $this->postJson("/api/v1/sessions/{$sessionId}/answers", [
            'session_token' => $token,
            'question_id' => $firstQuestionId,
            'answer_value' => 'Mobil Uygulama',
        ]);

        $response->assertOk()->assertJson([
            'next_question' => ['order' => 2, 'type' => 'multi_choice'],
            'progress' => ['current' => 2, 'total' => 3],
        ]);
    }

    public function test_multi_choice_answer_is_stored_as_json_and_advances_sequentially(): void
    {
        $bot = $this->makeBotWithFlow();
        [$sessionId, $token] = $this->openWidgetSession($bot);
        $secondQuestionId = $bot->active_flow->questions->firstWhere('order', 2)->id;

        $response = $this->postJson("/api/v1/sessions/{$sessionId}/answers", [
            'session_token' => $token,
            'question_id' => $secondQuestionId,
            'answer_value' => ['SEO', 'E-ticaret'],
        ]);

        $response->assertOk()->assertJson([
            'next_question' => ['order' => 3],
            'progress' => ['current' => 3, 'total' => 3],
        ]);
        $this->assertDatabaseHas('chat_session_answers', [
            'chat_session_id' => $sessionId,
            'question_id' => $secondQuestionId,
            'answer_value' => json_encode(['SEO', 'E-ticaret']),
        ]);
    }

    public function test_answering_the_last_question_returns_null_next_question(): void
    {
        $bot = $this->makeBotWithFlow();
        [$sessionId, $token] = $this->openWidgetSession($bot);
        $lastQuestionId = $bot->active_flow->questions->firstWhere('order', 3)->id;

        $response = $this->postJson("/api/v1/sessions/{$sessionId}/answers", [
            'session_token' => $token,
            'question_id' => $lastQuestionId,
            'answer_value' => 'bir not',
        ]);

        $response->assertOk()->assertJson(['next_question' => null]);
    }

    public function test_answer_for_a_question_outside_the_sessions_flow_is_rejected(): void
    {
        $bot = $this->makeBotWithFlow();
        [$sessionId, $token] = $this->openWidgetSession($bot);

        $otherBot = $this->makeBotWithFlow();
        $otherQuestionId = $otherBot->active_flow->questions->first()->id;

        $this->postJson("/api/v1/sessions/{$sessionId}/answers", [
            'session_token' => $token,
            'question_id' => $otherQuestionId,
            'answer_value' => 'x',
        ])->assertStatus(422);
    }

    public function test_answer_without_a_session_token_is_rejected(): void
    {
        $bot = $this->makeBotWithFlow();
        [$sessionId] = $this->openWidgetSession($bot);
        $firstQuestionId = $bot->active_flow->questions->firstWhere('order', 1)->id;

        $this->postJson("/api/v1/sessions/{$sessionId}/answers", [
            'question_id' => $firstQuestionId,
            'answer_value' => 'Web Sitesi',
        ])->assertForbidden();
    }

    public function test_answer_with_another_sessions_token_is_rejected(): void
    {
        $bot = $this->makeBotWithFlow();
        [$sessionId] = $this->openWidgetSession($bot);
        [, $otherToken] = $this->openWidgetSession($bot);
        $firstQuestionId = $bot->active_flow->questions->firstWhere('order', 1)->id;

        $this->postJson("/api/v1/sessions/{$sessionId}/answers", [
            'session_token' => $otherToken,
            'question_id' => $firstQuestionId,
            'answer_value' => 'Web Sitesi',
        ])->assertForbidden();
    }

    public function test_abandon_marks_session_as_abandoned(): void
    {
        $bot = $this->makeBotWithFlow();
        [$sessionId, $token] = $this->openWidgetSession($bot);

        $this->postJson("/api/v1/sessions/{$sessionId}/abandon", [
            'session_token' => $token,
        ])->assertNoContent();

        $this->assertSame('abandoned', ChatSession::find($sessionId)->status);
        $this->assertDatabaseHas('chat_session_events', [
            'chat_session_id' => $sessionId,
            'event_type' => 'abandoned',
        ]);
    }

    public function test_complete_marks_session_as_completed_and_dispatches_offer_job(): void
    {
        Queue::fake();

        $bot = $this->makeBotWithFlow();
        [$sessionId, $token] = $this->openWidgetSession($bot);

        $response = $this->postJson("/api/v1/sessions/{$sessionId}/complete", [
            'session_token' => $token,
        ]);

        $response->assertOk()->assertJson(['status' => 'processing']);
        $this->assertSame('completed', ChatSession::find($sessionId)->status);
        Queue::assertPushed(ProcessOfferJob::class, fn ($job) => $job->chatSessionId === $sessionId);
    }

    public function test_offer_generation_is_capped_per_bot_per_day(): void
    {
        Queue::fake();

        $bot = $this->makeBotWithFlow();

        for ($i = 0; $i < 50; $i++) {
            RateLimiter::hit('offer-generation:'.$bot->id, 86400);
        }

        [$sessionId, $token] = $this->openWidgetSession($bot);

        $this->postJson("/api/v1/sessions/{$sessionId}/complete", [
            'session_token' => $token,
        ])->assertOk();

        $this->assertSame('completed', ChatSession::find($sessionId)->status);
        Queue::assertNotPushed(ProcessOfferJob::class);
    }

    public function test_track_endpoint_records_a_site_visit(): void
    {
        $bot = $this->makeBotWithFlow();

        $this->postJson('/api/v1/track', [
            'bot_public_key' => $bot->public_key,
            'page_url' => 'https://musteri-sitesi.com/iletisim',
        ])->assertNoContent();

        $this->assertDatabaseHas('site_visits', [
            'bot_id' => $bot->id,
            'page_url' => 'https://musteri-sitesi.com/iletisim',
        ]);
    }

    public function test_public_endpoints_are_rate_limited(): void
    {
        $bot = $this->makeBotWithFlow();

        config(['security.rate_limits.widget_per_ip_and_bot' => 10]);

        for ($i = 0; $i < 10; $i++) {
            $this->getJson("/api/v1/bots/{$bot->public_key}")->assertOk();
        }

        $this->getJson("/api/v1/bots/{$bot->public_key}")->assertStatus(429);
    }

    /**
     * @return array{0: int, 1: string} [session_id, session_token]
     */
    protected function openWidgetSession(Bot $bot): array
    {
        $response = $this->postJson('/api/v1/sessions', [
            'bot_public_key' => $bot->public_key,
            'visitor_hash' => 'visitor-1',
        ]);

        return [$response->json('session_id'), $response->json('session_token')];
    }
}
