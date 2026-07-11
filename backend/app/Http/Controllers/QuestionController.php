<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionFlow;
use App\Services\ClaudeService;
use App\Services\QuestionSuggestionPromptBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class QuestionController extends Controller
{
    // Senkron bir çağrı — kullanıcı sonucu beklerken tarayıcıda oturuyor,
    // ProcessOfferJob'daki gibi kuyruklamak UX'i bozar. Bot başına saatlik
    // sınır, editörde art arda denemeleri engellemeden Claude maliyetini
    // sınırlar.
    private const MAX_SUGGESTIONS_PER_HOUR = 30;

    public function store(Request $request, QuestionFlow $flow): RedirectResponse
    {
        // $flow->bot resolves through Bot's BelongsToClient global scope, so
        // a cross-tenant flow ID silently yields null here rather than
        // throwing — authorize() would then receive a null Bot. Fail
        // explicitly with a 404 instead of relying on that incidental typing
        // behavior.
        abort_unless($flow->bot, 404);
        $this->authorize('update', $flow->bot);

        $validated = $this->validateQuestion($request, $flow);

        $nextOrder = (int) $flow->questions()->max('order') + 1;

        $flow->questions()->create([
            ...$validated,
            'order' => $nextOrder,
        ]);

        return back()->with('status', 'Soru eklendi.');
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        abort_unless($question->flow->bot, 404);
        $this->authorize('update', $question->flow->bot);

        $question->update($this->validateQuestion($request, $question->flow));

        return back()->with('status', 'Soru güncellendi.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        abort_unless($question->flow->bot, 404);
        $this->authorize('update', $question->flow->bot);

        $question->delete();

        return back()->with('status', 'Soru silindi.');
    }

    /**
     * Drag & drop sıralama: { "ordered_ids": [3, 1, 2] } şeklinde bir liste alır,
     * her sorunun `order` alanını listedeki pozisyonuna göre günceller.
     */
    public function reorder(Request $request, QuestionFlow $flow): JsonResponse
    {
        abort_unless($flow->bot, 404);
        $this->authorize('update', $flow->bot);

        $validated = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer', 'exists:questions,id'],
        ]);

        foreach ($validated['ordered_ids'] as $index => $questionId) {
            Question::where('id', $questionId)
                ->where('flow_id', $flow->id)
                ->update(['order' => $index + 1]);
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Akış editöründeki "AI'dan öneri al" butonu: mevcut sorulara ve
     * isteğe bağlı bir ipucuna göre Claude'dan bir sonraki soru için
     * question_text/type/options önerisi ister.
     */
    public function suggest(Request $request, QuestionFlow $flow, ClaudeService $claude, QuestionSuggestionPromptBuilder $builder): JsonResponse
    {
        abort_unless($flow->bot, 404);
        $this->authorize('update', $flow->bot);

        $validated = $request->validate([
            'hint' => ['nullable', 'string', 'max:500'],
        ]);

        $withinLimit = RateLimiter::attempt(
            'question-suggestion:'.$flow->bot_id,
            self::MAX_SUGGESTIONS_PER_HOUR,
            fn () => true,
            3600,
        );

        if (! $withinLimit) {
            return response()->json(['message' => 'Çok fazla öneri istendi, birazdan tekrar deneyin.'], 429);
        }

        try {
            $suggestion = $claude->generateStructuredJson(
                $builder->buildSystemPrompt($flow),
                $builder->buildUserMessage($flow, $validated['hint'] ?? null),
                $builder->jsonSchema(),
                'fast',
            );
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Öneri alınamadı, lütfen tekrar deneyin.'], 502);
        }

        return response()->json($suggestion);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateQuestion(Request $request, QuestionFlow $flow): array
    {
        $rules = [
            'question_text' => ['required', 'string'],
            'type' => ['required', 'in:single_choice,multi_choice,text,email,file'],
            'options' => ['nullable', 'array'],
            // 'nullable' şart: ConvertEmptyStringsToNull middleware'i boş bir
            // seçenek satırını null'a çeviriyor; bu olmadan validasyon sessizce
            // başarısız olur ve soru hiç kaydedilmeden forma geri dönülür
            // (kullanıcıya görünür bir hata da yansımaz — bkz. R6 kök neden notu).
            'options.*' => ['nullable', 'string', 'max:255'],
            'next_logic' => ['nullable', 'array'],
        ];

        $validated = $request->validate($rules);

        if ($validated['type'] === 'file') {
            abort_unless($flow->bot->client->hasFeature('file_question_type'), 403, 'Dosya yükleme soru tipi mevcut planınızda yer almıyor.');
        }

        if (in_array($validated['type'], ['single_choice', 'multi_choice'], true)) {
            $validated['options'] = array_values(array_filter($validated['options'] ?? []));

            // next_logic'teki hedef soru ID'leri, formun sunduğu seçeneklerin
            // ötesinde de gelebilir (ör. curl ile doğrudan istek) — bu yüzden
            // yalnızca AYNI flow'a ait soru ID'lerine izin verilir, aksi halde
            // başka bir client'ın flow'undaki bir soru ID'si next_logic'e
            // gömülüp o soru ziyaretçiye sızdırılabilir (bkz. Question::nextQuestion).
            $flowQuestionIds = $flow->questions()->pluck('id');

            $validated['next_logic'] = collect($validated['next_logic'] ?? [])
                ->only($validated['options'])
                ->map(fn ($value) => $value !== '' && $value !== null ? (int) $value : null)
                ->filter(fn (?int $value) => $value !== null && $flowQuestionIds->contains($value))
                ->toArray() ?: null;

            // Plan dallanmayı içermiyorsa next_logic sessizce boşaltılır —
            // sert bir 403 yerine, aksi halde plan düşürüldüğünde daha önce
            // dallandırılmış bir akışın soruları hiç düzenlenemezdi. Doğrusal
            // (next_logic boş) bir akış her zaman düşük pakette de çalışır.
            if ($validated['next_logic'] && ! $flow->bot->client->hasFeature('branching_flows')) {
                $validated['next_logic'] = null;
            }
        } else {
            $validated['options'] = null;
            $validated['next_logic'] = null;
        }

        return $validated;
    }
}
