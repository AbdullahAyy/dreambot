<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Widget'ın beklediği soru şekli (bkz. docs/archive/roadmap.md — Faz 3/4 API sözleşmesi).
 *
 * @mixin Question
 */
class QuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order' => $this->order,
            'question_text' => $this->question_text,
            'type' => $this->type,
            'options' => $this->options,
        ];
    }
}
