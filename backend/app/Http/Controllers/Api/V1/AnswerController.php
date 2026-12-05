<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Models\ChatSession;
use App\Models\Question;
use App\Support\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/sessions/{session}/answers — bkz. docs/archive/roadmap.md Faz 3/4 API
 * sözleşmesi: cevabı kaydeder, next_logic'e göre sıradaki soruyu döner.
 * `type=file` sorularında `answer_value` yerine multipart bir `file` alanı
 * gelir (bkz. widget/src/api.js submitFileAnswer) — Laravel bu isteği de
 * (Content-Type: multipart/form-data) aynı route/middleware zincirinden
 * (`session_token` dahil) sorunsuz geçirir, ekstra bir route gerekmez.
 */
class AnswerController extends Controller
{
    private const MAX_FILE_KB = 5120;

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
        ]);

        /** @var ChatSession $session */
        $session = $request->attributes->get('chatSession');

        $question = Question::findOrFail($request->integer('question_id'));

        // Cevap, bu oturumun pinlendiği flow'a ait olmayan bir soru için
        // gelmiş olabilir (örn. bayat/manipüle edilmiş bir istemci isteği).
        abort_if($question->flow_id !== $session->flow_id, 422, 'Soru bu oturumun akışına ait değil.');

        if ($question->type === 'file') {
            [$answerValue, $answerValueForStorage] = $this->storeUploadedFile($request, $session);
        } else {
            $validated = $request->validate(['answer_value' => ['required']]);
            $answerValue = $validated['answer_value'];
            $answerValueForStorage = is_array($answerValue) ? json_encode($answerValue) : $answerValue;
        }

        $session->answers()->create([
            'question_id' => $question->id,
            'answer_value' => $answerValueForStorage,
            'answered_at' => now(),
        ]);

        $session->events()->create([
            'event_type' => 'question_answered',
            'meta' => ['question_id' => $question->id, 'answer_value' => $question->type === 'file' ? ($answerValue['original_name'] ?? 'dosya') : $answerValue],
        ]);

        // Dosya sorularının next_logic dallanması yok (panel formu bu tipte
        // seçenek/dallanma alanını hiç göstermiyor) — sıradaki soruya
        // ilerlemek için scalar olmayan $answerValue'yu nextQuestion()'a
        // hiç geçirmeye gerek yok, null yeterli.
        $nextQuestion = $question->nextQuestion($question->type === 'file' ? null : $answerValue);

        $session->update(['last_question_id' => $nextQuestion?->id ?? $question->id]);

        $flowQuestions = $session->flow->questions;
        $totalQuestions = $flowQuestions->count();
        $currentPosition = $nextQuestion
            ? $flowQuestions->search(fn (Question $q) => $q->id === $nextQuestion->id) + 1
            : $totalQuestions;

        if ($nextQuestion) {
            $session->events()->create([
                'event_type' => 'question_viewed',
                'meta' => ['question_id' => $nextQuestion->id],
            ]);
        }

        return response()->json([
            'next_question' => $nextQuestion ? new QuestionResource($nextQuestion) : null,
            'progress' => ['current' => $currentPosition, 'total' => $totalQuestions],
        ]);
    }

    /**
     * Ziyaretçinin (kimliği doğrulanmamış, herkese açık uçtan gelen)
     * yüklediği dosyayı güvenli şekilde kaydeder:
     * - `mimes:` kuralı sadece uzantıya değil, dosyanın gerçek içeriğinden
     *   sniff edilen MIME tipine göre de doğrular (ör. `.pdf` uzantılı ama
     *   içeriği PHP betiği olan bir dosya reddedilir).
     * - `store()`'a hedef dosya adı VERİLMİYOR — Laravel rastgele bir hash
     *   üretir; ziyaretçinin gönderdiği orijinal dosya adı hiçbir zaman
     *   dosya sistemi path'ine karışmaz (path traversal / null byte
     *   enjeksiyonu riski yok), sadece görüntüleme amacıyla DB'ye
     *   metin olarak kaydedilir.
     * - Özel `uploads` diski kullanılır (yerelde storage/app/private,
     *   production'da R2 özel bucket) — tahmin edilebilir bir URL'den asla
     *   dışarıya açılmaz; indirme sadece panel üzerinden, oturum sahibi
     *   yetkilendirildikten sonra üretilen süreli imzalı URL ile mümkündür
     *   (bkz. Panel\SessionController::downloadAnswer).
     *
     * @return array{0: array{path: string, original_name: string, size: int}, 1: string}
     */
    protected function storeUploadedFile(Request $request, ChatSession $session): array
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,docx,csv,xlsx', 'max:'.self::MAX_FILE_KB],
        ]);

        $uploaded = $request->file('file');
        $storedPath = $uploaded->store('chat-uploads/'.$session->bot_id, FileStorage::uploadsDiskName());

        abort_if($storedPath === false, 500, 'Dosya kaydedilemedi.');

        $meta = [
            'path' => $storedPath,
            'original_name' => $uploaded->getClientOriginalName(),
            'size' => $uploaded->getSize(),
        ];

        return [$meta, json_encode($meta)];
    }
}
