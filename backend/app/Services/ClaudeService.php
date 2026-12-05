<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Claude Messages API istemcisi (Laravel Http facade — bkz. docs/archive/roadmap.md Görev 5.1).
 *
 * Yapılandırılmış JSON isteği system prompt'a "JSON döndür" yazmak yerine
 * `output_config.format` (json_schema) ile şema düzeyinde zorunlu kılınıyor —
 * Claude'un beklenmedik formatta cevap verme ihtimalini ortadan kaldırır
 * (Görev 5.2'nin "JSON parse hata yönetimi" ihtiyacını da büyük ölçüde
 * gereksiz kılar, yine de defensif bir kontrol aşağıda kalıyor).
 */
class ClaudeService
{
    private ?ClaudeUsage $lastUsage = null;

    /** Son generateStructuredJson() çağrısının token kullanımı (Faz 2.7). */
    public function lastUsage(): ?ClaudeUsage
    {
        return $this->lastUsage;
    }

    /**
     * @param  array<string, mixed>  $jsonSchema  JSON Schema (additionalProperties: false + required şart)
     * @return array<string, mixed> Şemaya uyan, parse edilmiş JSON
     */
    public function generateStructuredJson(
        string $systemPrompt,
        string $userMessage,
        array $jsonSchema,
        ?string $modelTier = null,
    ): array {
        $this->lastUsage = null;
        $model = $this->resolveModel($modelTier);

        $response = Http::timeout(config('claude.timeout'))->withHeaders([
            'x-api-key' => config('claude.api_key'),
            'anthropic-version' => config('claude.version'),
        ])->post(config('claude.base_url'), array_filter([
            'model' => $model,
            'max_tokens' => config('claude.max_tokens'),
            // Tek adımlı yapılandırılmış üretim: thinking kapalı. Kapatma
            // biçimi modele göre değişiyor (bkz. config/claude.php → thinking).
            'thinking' => config("claude.thinking.{$model}"),
            'system' => $systemPrompt,
            'messages' => [
                ['role' => 'user', 'content' => $userMessage],
            ],
            'output_config' => [
                'format' => [
                    'type' => 'json_schema',
                    'schema' => $jsonSchema,
                ],
            ],
        ], fn ($value) => $value !== null));

        $response->throw();

        $body = $response->json();

        // Reddedilen yanıtlar da faturalandığı için kullanım her durumda kaydedilir.
        $this->lastUsage = ClaudeUsage::fromResponse($body['model'] ?? $model, $body['usage'] ?? []);

        if (($body['stop_reason'] ?? null) === 'refusal') {
            throw new RuntimeException(
                'Claude isteği reddetti: '.($body['stop_details']['explanation'] ?? 'sebep belirtilmedi'),
            );
        }

        $text = collect($body['content'] ?? [])->firstWhere('type', 'text')['text'] ?? null;

        if ($text === null) {
            throw new RuntimeException('Claude yanıtında metin bloğu bulunamadı.');
        }

        $decoded = json_decode($text, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Claude yanıtı geçerli JSON değil: '.json_last_error_msg());
        }

        return $decoded;
    }

    protected function resolveModel(?string $tier): string
    {
        $tier ??= config('claude.model');

        $model = config("claude.models.{$tier}");

        if ($model === null) {
            throw new RuntimeException("Bilinmeyen Claude model tier: {$tier}");
        }

        return $model;
    }
}
