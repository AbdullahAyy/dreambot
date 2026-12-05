<?php

namespace Tests\Feature;

use App\Services\ClaudeService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClaudeServiceTest extends TestCase
{
    protected function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'subject' => ['type' => 'string'],
                'body_html' => ['type' => 'string'],
            ],
            'required' => ['subject', 'body_html'],
            'additionalProperties' => false,
        ];
    }

    public function test_it_sends_the_expected_request_shape_and_parses_structured_json(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'id' => 'msg_01abc',
                'type' => 'message',
                'role' => 'assistant',
                'model' => 'claude-sonnet-5-5',
                'stop_reason' => 'end_turn',
                'content' => [
                    ['type' => 'text', 'text' => '{"subject":"Size özel teklifimiz","body_html":"<p>Merhaba</p>"}'],
                ],
                'usage' => ['input_tokens' => 120, 'output_tokens' => 40],
            ]),
        ]);

        $result = (new ClaudeService)->generateStructuredJson(
            'Sen bir teklif e-postası yazan asistansın.',
            'Restoran müşterisi için Paket B teklifi hazırla.',
            $this->schema(),
        );

        $this->assertSame('Size özel teklifimiz', $result['subject']);
        $this->assertSame('<p>Merhaba</p>', $result['body_html']);

        Http::assertSent(function ($request) {
            return $request->url() === config('claude.base_url')
                && $request->hasHeader('x-api-key')
                && $request->hasHeader('anthropic-version', '2023-06-01')
                && $request['model'] === 'claude-sonnet-5-5'
                && $request['thinking'] === ['type' => 'between_tools']
                && $request['output_config']['format']['type'] === 'json_schema';
        });
    }

    public function test_it_uses_the_fast_tier_when_requested(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => '{"subject":"x","body_html":"y"}']],
                'stop_reason' => 'end_turn',
            ]),
        ]);

        (new ClaudeService)->generateStructuredJson('sys', 'user', $this->schema(), 'fast');

        Http::assertSent(fn ($request) => $request['model'] === 'claude-haiku-5-5'
            && $request['thinking'] === ['type' => 'disabled']);
    }

    public function test_it_throws_on_refusal(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'stop_reason' => 'refusal',
                'stop_details' => ['type' => 'refusal', 'explanation' => 'policy'],
                'content' => [],
            ]),
        ]);

        $this->expectException(\RuntimeException::class);

        (new ClaudeService)->generateStructuredJson('sys', 'user', $this->schema());
    }

    public function test_it_throws_when_model_is_not_valid_json(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'stop_reason' => 'end_turn',
                'content' => [['type' => 'text', 'text' => 'not json at all']],
            ]),
        ]);

        $this->expectException(\RuntimeException::class);

        (new ClaudeService)->generateStructuredJson('sys', 'user', $this->schema());
    }
}
