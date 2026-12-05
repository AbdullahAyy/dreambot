<?php

namespace App\Jobs;

use App\Models\ChatSession;
use App\Models\Offer;
use App\Services\ClaudeService;
use App\Services\OfferHtmlSanitizer;
use App\Services\OfferPromptBuilder;
use App\Support\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Oturum tamamlandığında (Görev 4.1'in complete() endpoint'i) dispatch edilir:
 * Claude'dan yapılandırılmış teklif JSON'ı üretir, offers kaydını oluşturur ve
 * gönderim için SendOfferEmailJob'ı (Görev 6.1) kuyruğa alır.
 */
class ProcessOfferJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** claude.timeout'tan büyük, Horizon ai kuyruğu zaman aşımından küçük. */
    public int $timeout = 170;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly int $chatSessionId)
    {
        $this->onQueue('ai');
    }

    public function handle(ClaudeService $claude, OfferPromptBuilder $promptBuilder, OfferHtmlSanitizer $sanitizer): void
    {
        $session = ChatSession::with(['bot.client', 'answers.question', 'offer'])->findOrFail($this->chatSessionId);
        TenantContext::set($session->bot->client_id, $session->bot_id);

        // Retry/eşzamanlılık güvenliği: bu oturum için Claude çağrısı daha
        // önce (bu job'ın önceki bir denemesinde ya da complete() endpoint'i
        // bir eşzamanlılık penceresinde iki kez tetiklendiyse) zaten başarıyla
        // tamamlanmışsa, Claude'u tekrar ücretlendirmemek için sadece
        // e-posta job'ını yeniden kuyruğa alıp çık.
        if ($session->offer && $session->offer->ai_raw_response) {
            SendOfferEmailJob::dispatch($session->offer->id);

            return;
        }

        $result = $claude->generateStructuredJson(
            $promptBuilder->buildSystemPrompt($session),
            $promptBuilder->buildUserMessage($session),
            $promptBuilder->jsonSchema(),
        );

        $offer = $session->offer()->updateOrCreate([], [
            ...($claude->lastUsage()?->toOfferAttributes() ?? []),
            'ai_raw_response' => json_encode($result),
            // body_html, ziyaretçinin serbest metin cevaplarından beslenen bir
            // AI çıktısı olduğu için güvenilmez kabul edilip sanitize ediliyor
            // (emails/offer.blade.php bunu {!! !!} ile escape'siz basıyor).
            'offer_html' => $sanitizer->sanitize($result['body_html']),
            'email_status' => 'queued',
            'error_message' => null,
        ]);

        SendOfferEmailJob::dispatch($offer->id);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('ProcessOfferJob failed', [
            'chat_session_id' => $this->chatSessionId,
            'error' => $exception->getMessage(),
        ]);

        Offer::updateOrCreate(
            ['chat_session_id' => $this->chatSessionId],
            ['email_status' => 'failed', 'error_message' => $exception->getMessage()],
        );
    }
}
