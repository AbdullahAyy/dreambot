<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Jobs\ProcessOfferJob;
use App\Models\Bot;
use App\Models\ChatSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Widget oturumunun yaşam döngüsü: başlat / terk edildi / tamamlandı
 * (bkz. docs/archive/roadmap.md — Faz 3/4 API sözleşmesi). Cevap kaydı ayrı bir
 * controller'da (AnswerController) — bkz. Görev 4.1.
 */
class SessionController extends Controller
{
    /**
     * Bot başına günlük tamamlanan-oturum → AI teklif üretimi tavanı. Genel
     * IP bazlı throttle (routes/api.php) tek bir saldırganı yavaşlatır ama
     * IP rotasyonuna karşı korumasız; bu tavan botun Claude API/e-posta
     * bütçesini IP'den bağımsız olarak sınırlar (bkz. güvenlik denetimi,
     * "maliyet tabanlı DoS" bulgusu).
     */
    private const MAX_DAILY_OFFERS_PER_BOT = 50;

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'visitor_hash' => ['required', 'string', 'max:255'],
            // Honeypot: gerçek widget bu alanı hiç göndermez, sadece formu
            // otomatik dolduran bot'lar dolduracaktır (Görev 4.2).
            'website' => ['nullable', 'string'],
        ]);

        if (filled($validated['website'] ?? null)) {
            return response()->json(['session_id' => 0, 'session_token' => null, 'first_question' => null, 'total_questions' => 0]);
        }

        /** @var Bot $bot */
        $bot = $request->attributes->get('bot');

        $flow = $bot->active_flow;
        $firstQuestion = $flow?->questions->first();

        // Sıralı/tahmin edilebilir session ID'leri tek başına bir sır değil —
        // sonraki her çağrıda bu tek seferlik token da zorunlu tutuluyor
        // (bkz. ResolveBotFromSession). Sadece hash'i saklanır, ham token
        // yalnızca bu yanıtla bir kez döner.
        $token = Str::random(40);

        $session = new ChatSession([
            'bot_id' => $bot->id,
            'flow_id' => $flow?->id,
            'visitor_hash' => $validated['visitor_hash'],
            'ip_hash' => hash('sha256', $request->ip() ?? ''),
            'started_at' => now(),
            'status' => 'open',
            'last_question_id' => $firstQuestion?->id,
        ]);
        $session->access_token_hash = hash('sha256', $token);
        $session->save();

        $session->events()->create(['event_type' => 'widget_opened']);

        if ($firstQuestion) {
            $session->events()->create([
                'event_type' => 'question_viewed',
                'meta' => ['question_id' => $firstQuestion->id],
            ]);
        }

        return response()->json([
            'session_id' => $session->id,
            'session_token' => $token,
            'first_question' => $firstQuestion ? new QuestionResource($firstQuestion) : null,
            'total_questions' => $flow?->questions->count() ?? 0,
        ]);
    }

    public function abandon(Request $request): Response
    {
        $session = $request->attributes->get('chatSession');

        if ($session->status === 'open') {
            $session->update(['status' => 'abandoned']);
            $session->events()->create(['event_type' => 'abandoned']);
        }

        return response()->noContent();
    }

    /**
     * Anket tamamlandığında çağrılır: oturumu tamamlandı olarak işaretler ve
     * ProcessOfferJob'ı (Görev 5.3) kuyruğa alır — widget'ın beklediği
     * { status: 'processing' } sözleşmesi korunur, gerçek üretim asenkron.
     */
    public function complete(Request $request): JsonResponse
    {
        $session = $request->attributes->get('chatSession');

        // Atomik `UPDATE ... WHERE status = 'open'`: iki eşzamanlı complete()
        // isteği (çift tıklama, istemci timeout sonrası retry) aynı satırı
        // hedeflediğinde MySQL bu satırı sıraya sokar, ikinci UPDATE'in
        // WHERE'i artık eşleşmez (affected=0) — böylece ProcessOfferJob en
        // fazla bir kez dispatch edilir. Önceki "önce oku, sonra ayrı
        // update" deseni bunu garanti etmiyordu: iki istek de status='open'
        // okuyup ikisi de job dispatch edebiliyordu (çift Claude çağrısı,
        // çift teklif e-postası).
        $completed = (bool) ChatSession::whereKey($session->id)
            ->where('status', 'open')
            ->update(['status' => 'completed', 'completed_at' => now()]);

        if ($completed) {
            $session->events()->create(['event_type' => 'completed']);

            $withinDailyLimit = RateLimiter::attempt(
                'offer-generation:'.$session->bot_id,
                self::MAX_DAILY_OFFERS_PER_BOT,
                fn () => true,
                86400,
            );

            if ($withinDailyLimit) {
                ProcessOfferJob::dispatch($session->id);
            }
        }

        return response()->json(['status' => 'processing']);
    }
}
