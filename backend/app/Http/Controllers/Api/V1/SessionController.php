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

/**
 * Widget oturumunun yaşam döngüsü: başlat / terk edildi / tamamlandı
 * (bkz. roadmap.md — Faz 3/4 API sözleşmesi). Cevap kaydı ayrı bir
 * controller'da (AnswerController) — bkz. Görev 4.1.
 */
class SessionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'visitor_hash' => ['required', 'string', 'max:255'],
            // Honeypot: gerçek widget bu alanı hiç göndermez, sadece formu
            // otomatik dolduran bot'lar dolduracaktır (Görev 4.2).
            'website' => ['nullable', 'string'],
        ]);

        if (filled($validated['website'] ?? null)) {
            return response()->json(['session_id' => 0, 'first_question' => null, 'total_questions' => 0]);
        }

        /** @var Bot $bot */
        $bot = $request->attributes->get('bot');

        $flow = $bot->active_flow;
        $firstQuestion = $flow?->questions->first();

        $session = ChatSession::create([
            'bot_id' => $bot->id,
            'flow_id' => $flow?->id,
            'visitor_hash' => $validated['visitor_hash'],
            'ip_hash' => hash('sha256', $request->ip() ?? ''),
            'started_at' => now(),
            'status' => 'open',
            'last_question_id' => $firstQuestion?->id,
        ]);

        $session->events()->create(['event_type' => 'widget_opened']);

        if ($firstQuestion) {
            $session->events()->create([
                'event_type' => 'question_viewed',
                'meta' => ['question_id' => $firstQuestion->id],
            ]);
        }

        return response()->json([
            'session_id' => $session->id,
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

        if ($session->status === 'open') {
            $session->update(['status' => 'completed', 'completed_at' => now()]);
            $session->events()->create(['event_type' => 'completed']);
            ProcessOfferJob::dispatch($session->id);
        }

        return response()->json(['status' => 'processing']);
    }
}
