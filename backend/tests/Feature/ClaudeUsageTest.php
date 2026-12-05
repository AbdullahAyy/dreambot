<?php

namespace Tests\Feature;

use App\Services\ClaudeUsage;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** Faz 2.7: teklif maliyeti hesabında model adından fiyat bulma. */
class ClaudeUsageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['claude.pricing' => [
            'claude-test' => ['input' => 1.0, 'output' => 1.0, 'cache_write' => 1.0, 'cache_read' => 1.0],
            'claude-test-5' => ['input' => 2.0, 'output' => 10.0, 'cache_write' => 2.5, 'cache_read' => 0.1],
            'claude-kademeli' => [
                'input' => 0.1, 'output' => 0.5, 'cache_write' => 0.125, 'cache_read' => 0.01,
                'long_context' => [
                    'threshold' => 100_000,
                    'input' => 0.5, 'output' => 2.5, 'cache_write' => 0.625, 'cache_read' => 0.05,
                ],
            ],
        ]]);
    }

    public function test_exact_model_name_uses_its_price(): void
    {
        $usage = new ClaudeUsage('claude-test-5', 1_000_000, 100_000);

        // 1M x $2/M + 100K x $10/M
        $this->assertSame(3.0, $usage->costUsd());
    }

    public function test_dated_model_name_uses_the_longest_matching_prefix(): void
    {
        Log::spy();

        $usage = new ClaudeUsage('claude-test-5-20261201', 1_000_000, 100_000, 400_000, 1_000_000);

        // claude-test değil claude-test-5: 2 + 1 + 1 (400K x $2.5/M) + 0.1
        $this->assertSame(4.1, $usage->costUsd());
        Log::shouldNotHaveReceived('warning');
    }

    public function test_prefix_must_end_at_a_dash_boundary(): void
    {
        // "claude-test-55" claude-test-5'in devamı değil; yalnızca claude-test eşleşir.
        $usage = new ClaudeUsage('claude-test-55', 1_000_000, 0);

        $this->assertSame(1.0, $usage->costUsd());
    }

    public function test_unknown_model_leaves_cost_empty_and_logs_a_warning(): void
    {
        Log::spy();

        $usage = new ClaudeUsage('baska-saglayici-model', 1000, 500);

        $this->assertNull($usage->costUsd());
        $attributes = $usage->toOfferAttributes();
        $this->assertNull($attributes['ai_cost_usd']);
        $this->assertSame(1000, $attributes['ai_input_tokens']);
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context) => $context === ['model' => 'baska-saglayici-model'])
            ->twice();
    }

    public function test_long_prompt_switches_every_line_item_to_long_context_price(): void
    {
        // Eşik altı: 100.000 token tam sınırda, standart fiyat.
        $atThreshold = new ClaudeUsage('claude-kademeli', 50_000, 1_000_000, 0, 50_000);
        $this->assertSame(round(0.005 + 0.5 + 0.0005, 6), $atThreshold->costUsd());

        // Cache okumaları da prompt uzunluğuna sayılır: 50K + 60K > 100K.
        $over = new ClaudeUsage('claude-kademeli', 50_000, 1_000_000, 0, 60_000);
        $this->assertSame(110_000, $over->promptTokens());
        $this->assertSame(round(0.025 + 2.5 + 0.003, 6), $over->costUsd());
    }

    public function test_configured_models_have_prices(): void
    {
        $this->refreshApplication();

        foreach (config('claude.models') as $model) {
            $this->assertNotNull((new ClaudeUsage($model, 1, 1))->costUsd(), "{$model} için fiyat yok");
        }
    }
}
