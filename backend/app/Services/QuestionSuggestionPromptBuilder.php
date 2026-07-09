<?php

namespace App\Services;

use App\Models\QuestionFlow;

/**
 * Akış editöründeki "AI'dan öneri al" butonu için ClaudeService'e gönderilecek
 * prompt'u ve beklenen JSON şemasını üretir — akıştaki mevcut sorular bağlama
 * dahil edilir ki önerilen soru daha önce sorulmuş bir soruyla çakışmasın.
 */
class QuestionSuggestionPromptBuilder
{
    public function buildSystemPrompt(QuestionFlow $flow): string
    {
        $client = $flow->bot->client;

        return <<<PROMPT
        Sen, "{$client->company_name}" adlı bir işletme için chatbot soru
        akışı tasarlayan bir uzmansın. Ziyaretçilere sırayla sorular sorularak
        ihtiyaçları öğreniliyor, toplanan cevaplara göre Claude AI ile
        kişiselleştirilmiş bir teklif e-postası oluşturuluyor.

        İşletme sektörü: {$client->sector}
        İşletme açıklaması: {$client->description}

        Görevin: akışa eklenecek BİR sonraki soruyu öner. Soru, ziyaretçinin
        ihtiyacını, bütçesini ya da tercihini anlamaya yardımcı olmalı ve
        akıştaki mevcut sorulardan hiçbiriyle anlam olarak çakışmamalı.
        "single_choice" ve "multi_choice" tiplerinde 2-5 kısa ve net seçenek
        üret; "text" ve "email" tiplerinde options alanını null bırak.
        Uygunsa seçeneklerden birini, listenin dışında bir cevap için
        "Diğer (Kendiniz girin)" yap — widget bunu otomatik olarak serbest
        metin girişine çevirir. Akışta henüz bir "email" tipinde soru yoksa ve
        akış tamamlanmaya yakınsa, teklifin gönderileceği e-posta adresini
        soran bir "email" tipi soru önermeyi düşün.
        PROMPT;
    }

    public function buildUserMessage(QuestionFlow $flow, ?string $hint): string
    {
        $existing = $flow->questions()->orderBy('order')->get();

        $existingText = $existing->isEmpty()
            ? 'Akışta henüz hiç soru yok — bu ilk soru olacak.'
            : $existing->map(function ($question) {
                $optionsText = $question->options ? ' (Seçenekler: '.implode(', ', $question->options).')' : '';

                return "- [{$question->type}] {$question->question_text}{$optionsText}";
            })->implode("\n");

        $message = "Akıştaki mevcut sorular:\n{$existingText}";

        if ($hint) {
            $message .= "\n\nEklenecek sorunun konusu hakkında ipucu: {$hint}";
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'question_text' => ['type' => 'string'],
                'type' => ['type' => 'string', 'enum' => ['single_choice', 'multi_choice', 'text', 'email']],
                'options' => [
                    'anyOf' => [
                        ['type' => 'array', 'items' => ['type' => 'string']],
                        ['type' => 'null'],
                    ],
                ],
            ],
            'required' => ['question_text', 'type', 'options'],
            'additionalProperties' => false,
        ];
    }
}
