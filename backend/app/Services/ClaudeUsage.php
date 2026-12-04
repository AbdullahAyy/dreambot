<?php

namespace App\Services;

/**
 * Tek bir Claude yanıtının token kullanımı ve config('claude.pricing')
 * ile hesaplanan maliyeti (USD).
 */
final readonly class ClaudeUsage
{
    public function __construct(
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $cacheWriteTokens = 0,
        public int $cacheReadTokens = 0,
    ) {}

    /** @param  array<string, mixed>  $usage  Messages API yanıtındaki `usage` alanı */
    public static function fromResponse(string $model, array $usage): self
    {
        return new self(
            $model,
            (int) ($usage['input_tokens'] ?? 0),
            (int) ($usage['output_tokens'] ?? 0),
            (int) ($usage['cache_creation_input_tokens'] ?? 0),
            (int) ($usage['cache_read_input_tokens'] ?? 0),
        );
    }

    /**
     * Fiyatı tanımlı olmayan bir model için null döner (yanlış bir sayı
     * yazmaktansa boş bırakmak daha iyi; token sayıları yine kaydedilir).
     */
    public function costUsd(): ?float
    {
        $price = config("claude.pricing.{$this->model}");

        if (! is_array($price)) {
            return null;
        }

        $perToken = fn (string $key) => ((float) ($price[$key] ?? 0)) / 1_000_000;

        return round(
            $this->inputTokens * $perToken('input')
            + $this->outputTokens * $perToken('output')
            + $this->cacheWriteTokens * $perToken('cache_write')
            + $this->cacheReadTokens * $perToken('cache_read'),
            6,
        );
    }

    /** @return array<string, mixed> offers tablosu sütunları */
    public function toOfferAttributes(): array
    {
        return [
            'ai_model' => $this->model,
            'ai_input_tokens' => $this->inputTokens,
            'ai_output_tokens' => $this->outputTokens,
            'ai_cache_write_tokens' => $this->cacheWriteTokens,
            'ai_cache_read_tokens' => $this->cacheReadTokens,
            'ai_cost_usd' => $this->costUsd(),
        ];
    }
}
