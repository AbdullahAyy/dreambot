<?php

namespace App\Http\Controllers\Panel;

use App\Exports\SessionsExport;
use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Models\ChatSessionAnswer;
use App\Support\FileStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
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
     * Tek bir oturumun PDF çıktısı — show() ile aynı veriyi, panelin geri
     * kalanından bağımsız (dompdf CSS değişkenlerini desteklemediği için
     * sabit renklerle yazılmış) ayrı bir Blade şablonuyla render eder.
     */
    public function exportPdf(ChatSession $session): Response
    {
        $this->authorize('view', $session);

        // Oturumun ait olduğu bot'un client'ının planı esas alınır (superadmin
        // başka bir client'ın oturumunu görüntülüyor olabilir — kendi
        // (client'ı olmayan) hesabının planı değil, oturum sahibinin planı
        // geçerli olmalı).
        abort_unless($session->bot->client->hasFeature('export_pdf'), 403, 'PDF dışa aktarma mevcut planınızda yer almıyor.');

        $session->load(['bot', 'offer', 'answers.question', 'flow.questions']);

        $flowQuestions = $session->flow?->questions ?? collect();

        $pdf = Pdf::loadView('panel.sessions.pdf', [
            'session' => $session,
            'flowQuestions' => $flowQuestions,
            'answersByQuestion' => $session->answers->keyBy('question_id'),
            'offer' => $session->offer,
            'offerMeta' => $session->offer?->ai_raw_response ? json_decode($session->offer->ai_raw_response, true) : null,
            'statusLabels' => ['open' => 'Devam Ediyor', 'completed' => 'Tamamlandı', 'abandoned' => 'Yarıda Bırakıldı'],
        ]);

        return $pdf->download("oturum-{$session->id}.pdf");
    }

    /**
     * Client'ın botuna ait tüm oturumların (sayfalama olmadan) Excel çıktısı.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $bot = $request->user()->client->bots()->first();

        abort_unless($bot, 404);
        abort_unless($bot->client->hasFeature('export_excel'), 403, 'Excel dışa aktarma mevcut planınızda yer almıyor.');

        $writer = new Xlsx((new SessionsExport($bot))->toSpreadsheet());

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'oturumlar.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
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
    public function downloadAnswer(ChatSession $session, ChatSessionAnswer $answer): RedirectResponse
    {
        $this->authorize('view', $session);

        abort_if($answer->chat_session_id !== $session->id, 404);
        abort_if($answer->question->type !== 'file', 404);

        $meta = json_decode($answer->answer_value, true);
        abort_if(! is_array($meta) || empty($meta['path']), 404);
        abort_unless(FileStorage::uploads()->exists($meta['path']), 404);

        // Dosya uygulama üzerinden akmıyor: yetki kontrolünden sonra kısa
        // süreli imzalı URL'ye yönlendiriyoruz (R2'de doğrudan bucket'tan iner).
        return redirect()->away(
            FileStorage::temporaryDownloadUrl($meta['path'], $meta['original_name'] ?? 'dosya'),
        );
    }
}
