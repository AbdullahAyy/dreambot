<?php

namespace Tests\Feature;

use App\Jobs\ProcessOfferJob;
use App\Mail\OfferMail;
use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\Client;
use App\Models\Package;
use App\Services\ClaudeService;
use App\Services\OfferHtmlSanitizer;
use App\Services\OfferPromptBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProcessOfferJobTest extends TestCase
{
    use RefreshDatabase;

    protected function makeSessionWithAnswers(bool $withEmailQuestion = true): ChatSession
    {
        $client = Client::factory()->create([
            'company_name' => 'Lezzet Restoran',
            'sector' => 'Restoran',
            'description' => 'Şehir merkezinde aile işletmesi bir restoran.',
            'ai_tone' => 'samimi',
        ]);
        Package::factory()->for($client)->create(['name' => 'Paket A', 'price' => 1500, 'price_type' => 'fixed']);
        Package::factory()->for($client)->create(['name' => 'Paket B', 'price' => 3000, 'price_type' => 'fixed']);
        $bot = Bot::factory()->for($client)->create(['domain' => null]);
        $flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);

        $q1 = $flow->questions()->create([
            'order' => 1, 'question_text' => 'Hangi hizmetle ilgileniyorsunuz?',
            'type' => 'single_choice', 'options' => ['Paket A', 'Paket B'],
        ]);
        $q2 = $flow->questions()->create([
            'order' => 2, 'question_text' => 'İlgilendiğiniz ek özellikler?',
            'type' => 'multi_choice', 'options' => ['SEO', 'E-ticaret'],
        ]);

        $session = ChatSession::create([
            'bot_id' => $bot->id, 'flow_id' => $flow->id, 'visitor_hash' => 'v1',
            'started_at' => now(), 'status' => 'completed', 'completed_at' => now(),
        ]);
        $session->answers()->create(['question_id' => $q1->id, 'answer_value' => 'Paket B', 'answered_at' => now()]);
        $session->answers()->create(['question_id' => $q2->id, 'answer_value' => json_encode(['SEO', 'E-ticaret']), 'answered_at' => now()->addSecond()]);

        if ($withEmailQuestion) {
            $q3 = $flow->questions()->create([
                'order' => 3, 'question_text' => 'E-posta adresiniz?', 'type' => 'email',
            ]);
            $session->answers()->create(['question_id' => $q3->id, 'answer_value' => 'ziyaretci@example.com', 'answered_at' => now()->addSeconds(2)]);
        }

        return $session->fresh();
    }

    public function test_prompt_builder_includes_client_profile_and_answers_but_not_the_email(): void
    {
        $session = $this->makeSessionWithAnswers();
        $session->load(['bot.client', 'answers.question']);
        $builder = new OfferPromptBuilder;

        $system = $builder->buildSystemPrompt($session);
        $user = $builder->buildUserMessage($session);

        $this->assertStringContainsString('Lezzet Restoran', $system);
        $this->assertStringContainsString('Restoran', $system);
        $this->assertStringContainsString('samimi ve sıcak', $system);
        $this->assertStringContainsString('Paket A: 1.500,00₺', $system);
        $this->assertStringContainsString('Paket B: 3.000,00₺', $system);

        $this->assertStringContainsString('Hangi hizmetle ilgileniyorsunuz?: Paket B', $user);
        $this->assertStringContainsString('İlgilendiğiniz ek özellikler?: SEO, E-ticaret', $user);
        $this->assertStringNotContainsString('ziyaretci@example.com', $user);
    }

    public function test_process_offer_job_creates_an_offer_and_sends_it_by_email(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'stop_reason' => 'end_turn',
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'subject' => 'Size özel Paket B teklifi',
                        'body_html' => '<p>Merhaba, size özel bir teklifimiz var.</p>',
                        'price_range' => '3.000₺ - 3.500₺',
                        'recommended_package' => 'Paket B',
                    ]),
                ]],
            ]),
        ]);
        Mail::fake();

        $session = $this->makeSessionWithAnswers();

        (new ProcessOfferJob($session->id))->handle(app(ClaudeService::class), app(OfferPromptBuilder::class), app(OfferHtmlSanitizer::class));

        $offer = $session->offer()->first();
        $raw = json_decode($offer->ai_raw_response, true);
        $this->assertSame('Paket B', $raw['recommended_package']);
        $this->assertSame('<p>Merhaba, size özel bir teklifimiz var.</p>', $offer->offer_html);

        $this->assertSame('sent', $offer->fresh()->email_status);
        Mail::assertSent(OfferMail::class, fn ($mail) => $mail->hasTo('ziyaretci@example.com'));
    }

    public function test_process_offer_job_sanitizes_malicious_html_in_the_ai_response(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'stop_reason' => 'end_turn',
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'subject' => 'Teklifiniz hazır',
                        'body_html' => '<p onclick="alert(1)">Merhaba <script>alert(document.cookie)</script>'
                            .'<img src=x onerror="alert(1)"> <strong>fırsatı</strong> kaçırmayın! '
                            .'<a href="javascript:alert(1)">tıkla</a></p>',
                        'price_range' => '1.000₺',
                        'recommended_package' => 'Paket A',
                    ]),
                ]],
            ]),
        ]);
        Mail::fake();

        $session = $this->makeSessionWithAnswers();

        (new ProcessOfferJob($session->id))->handle(app(ClaudeService::class), app(OfferPromptBuilder::class), app(OfferHtmlSanitizer::class));

        $offerHtml = $session->offer()->first()->offer_html;

        $this->assertStringNotContainsString('<script', $offerHtml);
        $this->assertStringNotContainsString('onerror', $offerHtml);
        $this->assertStringNotContainsString('onclick', $offerHtml);
        $this->assertStringNotContainsString('javascript:', $offerHtml);
        $this->assertStringNotContainsString('<img', $offerHtml);
        $this->assertStringContainsString('<strong>fırsatı</strong>', $offerHtml);
        $this->assertStringContainsString('Merhaba', $offerHtml);

        // Ham AI çıktısı (ai_raw_response) hâlâ değişmeden, denetim/debug amaçlı saklanıyor.
        $rawResponse = json_decode($session->offer()->first()->ai_raw_response, true);
        $this->assertStringContainsString('<script>', $rawResponse['body_html']);
    }

    public function test_offer_is_marked_failed_when_the_flow_has_no_email_question(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'stop_reason' => 'end_turn',
                'content' => [['type' => 'text', 'text' => json_encode([
                    'subject' => 'x', 'body_html' => '<p>y</p>', 'price_range' => 'z', 'recommended_package' => 'w',
                ])]],
            ]),
        ]);
        Mail::fake();

        $session = $this->makeSessionWithAnswers(withEmailQuestion: false);

        (new ProcessOfferJob($session->id))->handle(app(ClaudeService::class), app(OfferPromptBuilder::class), app(OfferHtmlSanitizer::class));

        $this->assertSame('failed', $session->offer()->first()->email_status);
        Mail::assertNothingSent();
    }

    public function test_failed_marks_the_offer_as_failed_with_the_error_message(): void
    {
        $session = $this->makeSessionWithAnswers();

        (new ProcessOfferJob($session->id))->failed(new \RuntimeException('Claude API zaman aşımına uğradı.'));

        $this->assertDatabaseHas('offers', [
            'chat_session_id' => $session->id,
            'email_status' => 'failed',
            'error_message' => 'Claude API zaman aşımına uğradı.',
        ]);
    }

    /** Faz 2.7: her teklif için Claude token kullanımı ve maliyeti kaydedilir. */
    public function test_process_offer_job_records_token_usage_and_cost(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'model' => 'claude-sonnet-5-5',
                'stop_reason' => 'end_turn',
                'usage' => [
                    'input_tokens' => 1000,
                    'output_tokens' => 500,
                    'cache_creation_input_tokens' => 0,
                    'cache_read_input_tokens' => 2000,
                ],
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'subject' => 'Teklif',
                        'body_html' => '<p>Teklif</p>',
                        'price_range' => '1.000₺',
                        'recommended_package' => 'Paket A',
                    ]),
                ]],
            ]),
        ]);
        Mail::fake();
        $session = $this->makeSessionWithAnswers();

        (new ProcessOfferJob($session->id))->handle(app(ClaudeService::class), app(OfferPromptBuilder::class), app(OfferHtmlSanitizer::class));

        $offer = $session->offer()->first();
        $this->assertSame('claude-sonnet-5-5', $offer->ai_model);
        $this->assertSame(1000, $offer->ai_input_tokens);
        $this->assertSame(500, $offer->ai_output_tokens);
        $this->assertSame(2000, $offer->ai_cache_read_tokens);
        // 1000 x $2/M + 500 x $10/M + 2000 x $0.10/M = 0.002 + 0.005 + 0.0002
        $this->assertSame('0.007200', $offer->ai_cost_usd);
    }

    public function test_unknown_model_keeps_tokens_but_leaves_cost_empty(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'model' => 'claude-bilinmeyen-model',
                'stop_reason' => 'end_turn',
                'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'subject' => 'Teklif',
                        'body_html' => '<p>Teklif</p>',
                        'price_range' => '1.000₺',
                        'recommended_package' => 'Paket A',
                    ]),
                ]],
            ]),
        ]);
        Mail::fake();
        $session = $this->makeSessionWithAnswers();

        (new ProcessOfferJob($session->id))->handle(app(ClaudeService::class), app(OfferPromptBuilder::class), app(OfferHtmlSanitizer::class));

        $offer = $session->offer()->first();
        $this->assertSame(10, $offer->ai_input_tokens);
        $this->assertNull($offer->ai_cost_usd);
    }
}
