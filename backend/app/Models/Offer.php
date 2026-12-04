<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'chat_session_id', 'ai_raw_response', 'offer_html', 'email_status', 'sent_at', 'error_message',
    'ai_model', 'ai_input_tokens', 'ai_output_tokens', 'ai_cache_write_tokens', 'ai_cache_read_tokens', 'ai_cost_usd',
])]
class Offer extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'ai_input_tokens' => 'integer',
            'ai_output_tokens' => 'integer',
            'ai_cache_write_tokens' => 'integer',
            'ai_cache_read_tokens' => 'integer',
            'ai_cost_usd' => 'decimal:6',
        ];
    }

    /** @return BelongsTo<ChatSession, $this> */
    public function chatSession(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class);
    }

    /**
     * `ai_raw_response`'un decode edilmiş hali — `subject`, `price_range`,
     * `recommended_package` alanları burada, sanitize edilmiş gövde ise
     * ayrıca `offer_html` kolonunda tutuluyor (bkz. ProcessOfferJob).
     * Şablon render'ında (OfferTemplateRenderer) `body_html` anahtarı
     * kasıtlı olarak `offer_html` ile değiştirilir — ham AI çıktısı değil,
     * sanitize edilmiş sürüm e-postaya/önizlemeye gömülür.
     *
     * @return array{subject: string, body_html: string, price_range: string, recommended_package: string}
     */
    public function templateData(): array
    {
        $raw = json_decode($this->ai_raw_response, true) ?? [];

        return [
            'subject' => $raw['subject'] ?? 'Size özel teklifimiz',
            'body_html' => $this->offer_html ?? '',
            'price_range' => $raw['price_range'] ?? '',
            'recommended_package' => $raw['recommended_package'] ?? '',
        ];
    }

    /**
     * Ziyaretçinin flow'daki e-posta tipi soruya verdiği cevaptan alıcı
     * adresini çözer — hem gönderim (SendOfferEmailJob) hem de gönderim
     * öncesi merge-tag/mail render'ı (OfferMail) aynı mantığı kullanır.
     * Flow'da e-posta sorusu yoksa veya cevap geçersizse null döner.
     */
    public function recipientEmail(): ?string
    {
        $answer = $this->chatSession->answers->first(
            fn ($answer) => $answer->question->type === 'email',
        );

        if (! $answer || ! filter_var($answer->answer_value, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $answer->answer_value;
    }
}
