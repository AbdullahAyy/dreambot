<?php

namespace App\Http\Controllers;

use App\Models\Bot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuestionFlowController extends Controller
{
    /**
     * Bot'un aktif (canlı düzenlenen) soru akışını gösterir; hiç yoksa
     * ilk (v1) akışı oluşturur.
     */
    public function edit(Bot $bot): View
    {
        $this->authorize('update', $bot);

        $flow = $bot->active_flow ?? $bot->questionFlows()->create([
            'version' => 1,
            'is_active' => true,
        ]);

        $flow->load(['questions' => fn ($q) => $q->orderBy('order')]);

        return view('bots.flow', compact('bot', 'flow'));
    }

    /**
     * Mevcut aktif akışı dondurup (is_active=false) yeni bir versiyon açar.
     * Dondurulan akış, ona pinlenmiş (chat_sessions.flow_id) devam eden/tamamlanmış
     * oturumlar için olduğu gibi korunur; yeni versiyon mevcut soruların bir
     * kopyasıyla başlar ve düzenlemeye açık kalır.
     */
    public function publish(Bot $bot): RedirectResponse
    {
        $this->authorize('update', $bot);

        $currentFlow = $bot->active_flow;

        if (! $currentFlow) {
            return back();
        }

        // E-posta tipi soru olmadan yayınlanan bir akış, teklif e-postasının
        // hiçbir zaman gönderilememesi anlamına gelir (bkz.
        // SendOfferEmailJob::resolveRecipientEmail, Bot::isReadyForActivation).
        // Bu yüzden yayınlamadan önce burada da engellenir — sadece bot
        // aktivasyonuna kadar beklenmez.
        if (! $currentFlow->questions()->where('type', 'email')->exists()) {
            return back()->with('error', 'Yayınlanamadı: soru akışında e-posta tipinde bir soru olması gerekiyor (teklif buradan gönderilir).');
        }

        DB::transaction(function () use ($bot, $currentFlow) {
            $currentFlow->update(['is_active' => false]);

            $newFlow = $bot->questionFlows()->create([
                'version' => $currentFlow->version + 1,
                'is_active' => true,
            ]);

            foreach ($currentFlow->questions as $question) {
                $newFlow->questions()->create([
                    'order' => $question->order,
                    'question_text' => $question->question_text,
                    'type' => $question->type,
                    'options' => $question->options,
                    'next_logic' => $question->next_logic,
                ]);
            }
        });

        return redirect()->route('bots.flow.edit', $bot)
            ->with('status', 'Yeni versiyon yayınlandı. Önceki versiyon, ona bağlı oturumlar için korunuyor.');
    }
}
