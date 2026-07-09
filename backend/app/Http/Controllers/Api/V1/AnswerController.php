<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Models\ChatSession;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/sessions/{session}/answers — bkz. roadmap.md Faz 3/4 API
 * sözleşmesi: cevabı kaydeder, next_logic'e göre sıradaki soruyu döner.
 */
class AnswerController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'answer_value' => ['required'],
        ]);

        /** @var ChatSession $session */
        $session = $request->attributes->get('chatSession');

        $question = Question::findOrFail($validated['question_id']);

        // Cevap, bu oturumun pinlendiği flow'a ait olmayan bir soru için
        // gelmiş olabilir (örn. bayat/manipüle edilmiş bir istemci isteği).
        abort_if($question->flow_id !== $session->flow_id, 422, 'Soru bu oturumun akışına ait değil.');

        $answerValue = $validated['answer_value'];

        $session->answers()->create([
            'question_id' => $question->id,
            'answer_value' => is_array($answerValue) ? json_encode($answerValue) : $answerValue,
            'answered_at' => now(),
        ]);

        $session->events()->create([
            'event_type' => 'question_answered',
            'meta' => ['question_id' => $question->id, 'answer_value' => $answerValue],
        ]);

        $nextQuestion = $question->nextQuestion($answerValue);

        $session->update(['last_question_id' => $nextQuestion?->id ?? $question->id]);

        // Dallanan akışlarda (next_logic) ilerleme, flow'daki TÜM sorulara
        // göre değil bu oturumun gerçekten izleyeceği yola göre
        // hesaplanmalı — aksi halde bir dal bir soruyu atladığında "current"
        // numarası aniden ileri zıplar (ör. 3/6 → 5/6 yerine 3/6 → 4/5).
        // Henüz cevaplanmamış gelecekteki bir dal noktası, next_logic'siz
        // varsayılan sıralı yolu izleyecekmiş gibi tahmin edilir; gerçek
        // cevap geldikçe her adımda yeniden hesaplanıp kendini düzeltir.
        $flowQuestions = $session->flow->questions;
        $answeredCount = $session->answers()->count();

        if ($nextQuestion) {
            $currentPosition = $answeredCount + 1;
            $remainingAfterNext = $flowQuestions->where('order', '>', $nextQuestion->order)->count();
            $totalQuestions = $currentPosition + $remainingAfterNext;
        } else {
            $currentPosition = $answeredCount;
            $totalQuestions = $answeredCount;
        }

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
}
