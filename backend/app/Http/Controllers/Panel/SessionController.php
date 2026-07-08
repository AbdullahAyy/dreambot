<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    /**
     * Client'ın botuna ait tüm sohbet oturumlarının listesi.
     */
    public function index(Request $request): View
    {
        $bot = $request->user()->client->bots()->first();

        $sessions = $bot
            ? ChatSession::where('bot_id', $bot->id)
                ->withCount('answers')
                ->with(['offer', 'flow.questions'])
                ->orderByDesc('started_at')
                ->paginate(20)
            : null;

        return view('panel.sessions.index', [
            'bot' => $bot,
            'sessions' => $sessions,
        ]);
    }

    /**
     * Tek bir oturumun tüm detayı: cevaplanan sorular, oluşturulan teklif,
     * e-posta gönderim durumu.
     */
    public function show(ChatSession $session): View
    {
        $this->authorize('view', $session);

        $session->load(['bot', 'offer', 'answers.question', 'flow.questions']);

        $flowQuestions = $session->flow?->questions ?? collect();

        $recipientAnswer = $session->answers->first(
            fn ($answer) => $answer->question->type === 'email'
        );

        return view('panel.sessions.show', [
            'session' => $session,
            'flowQuestions' => $flowQuestions,
            'recipientEmail' => $recipientAnswer?->answer_value,
        ]);
    }
}
