<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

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
     * yazmaktansa boş bırakmak daha iyi; token sayıları yine kaydedilir)
     * ve model adıyla uyarı loglar.
     */
    public function costUsd(): ?float
    {
        $price = self::priceFor($this->model);

        if ($price === null) {
            Log::warning('Claude modeli için fiyat tanımlı değil, teklif maliyeti boş kaldı.', [
                'model' => $this->model,
            ]);

            return null;
        }

        // Prompt uzunluğu eşiği aşan istekte tüm kalemler uzun bağlam fiyatından.
        $long = $price['long_context'] ?? null;
        if (is_array($long) && $this->promptTokens() > (int) ($long['threshold'] ?? PHP_INT_MAX)) {
            $price = $long;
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

    /** Fiyat kademesini belirleyen prompt uzunluğu: tüm girdi token'ları. */
    public function promptTokens(): int
    {
        return $this->inputTokens + $this->cacheWriteTokens + $this->cacheReadTokens;
    }

    /**
     * config('claude.pricing') anahtarlarından model adının en uzun ön ekini
     * bulur. API sürüm tarihli bir ad dönebilir (claude-sonnet-5-5-20261201);
     * ön ek ya adın tamamı olmalı ya da ardından '-' gelmeli.
     *
     * @return array<string, mixed>|null
     */
    private static function priceFor(string $model): ?array
    {
        $match = null;
        $matchLength = 0;

        foreach ((array) config('claude.pricing', []) as $prefix => $price) {
            $prefix = (string) $prefix;

            if (! is_array($price) || strlen($prefix) <= $matchLength) {
                continue;
            }

            if ($model === $prefix || str_starts_with($model, $prefix.'-')) {
                $match = $price;
                $matchLength = strlen($prefix);
            }
        }

        return $match;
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
