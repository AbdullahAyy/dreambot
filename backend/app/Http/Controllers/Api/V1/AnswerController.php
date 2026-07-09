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
}
