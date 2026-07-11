<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Models\ChatSessionAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    /**
     * Ziyaretçinin `file` tipi bir soruya yüklediği dosyayı indirir.
     * Dosyalar `local` (özel, herkese açık olmayan) diskte tutulur — bu
     * route, tıpkı `show()` gibi ChatSessionPolicy::view() ile yetkilendirilir;
     * yani sadece o oturumun ait olduğu bot'un client'ı (veya superadmin)
     * indirebilir. `$answer`'ın gerçekten `$session`'a ait olduğu ve
     * gerçekten `file` tipi bir soruya verildiği ayrıca doğrulanır — aksi
     * halde URL'deki `{answer}` ID'si değiştirilerek başka bir oturumun
     * (dolayısıyla başka bir client'ın) dosyasına erişilebilir.
     */
    public function downloadAnswer(ChatSession $session, ChatSessionAnswer $answer): StreamedResponse
    {
        $this->authorize('view', $session);

        abort_if($answer->chat_session_id !== $session->id, 404);
        abort_if($answer->question->type !== 'file', 404);

        $meta = json_decode($answer->answer_value, true);
        abort_if(! is_array($meta) || empty($meta['path']), 404);
        abort_unless(Storage::disk('local')->exists($meta['path']), 404);

        return Storage::disk('local')->download($meta['path'], $meta['original_name'] ?? 'dosya');
    }
}
