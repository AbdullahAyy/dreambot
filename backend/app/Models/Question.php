<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

/**
 * Enum değerleri ham SQL ile genişletildiği için statik analiz migration'lardan
 * okuyamıyor; gerçek değerler burada (bkz. QuestionController doğrulaması).
 *
 * @property 'single_choice'|'multi_choice'|'text'|'email'|'file' $type
 */
#[Fillable(['flow_id', 'order', 'question_text', 'type', 'options', 'next_logic'])]
class Question extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'next_logic' => 'array',
        ];
    }

    /** @return BelongsTo<QuestionFlow, $this> */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(QuestionFlow::class, 'flow_id');
    }

    /**
     * Verilen cevaba göre sıradaki soruyu belirler: önce next_logic'te
     * seçilen seçenek(ler) için bir eşleşme aranır (single/multi_choice),
     * bulunamazsa akıştaki bir sonraki soruya (order'a göre) düşülür.
     * Hiçbiri yoksa null döner — bu, akışın bittiği anlamına gelir.
     */
    public function nextQuestion(mixed $answerValue): ?self
    {
        $explicitId = $this->resolveExplicitNextId($answerValue);

        if ($explicitId !== null) {
            // Aynı flow'a scope'lanır — next_logic teorik olarak (ör. eski
            // bir veri veya kontrolcü katmanındaki doğrulamayı atlayan bir
            // istek) başka bir flow'un soru ID'sini taşısa bile, burada asla
            // farklı bir flow'un (dolayısıyla başka bir tenant'ın) sorusu
            // döndürülmez.
            return static::where('flow_id', $this->flow_id)->find($explicitId);
        }

        return static::where('flow_id', $this->flow_id)
            ->where('order', '>', $this->order)
            ->orderBy('order')
            ->first();
    }

    protected function resolveExplicitNextId(mixed $answerValue): ?int
    {
        if (empty($this->next_logic)) {
            return null;
        }

        foreach (Arr::wrap($answerValue) as $option) {
            if (isset($this->next_logic[$option])) {
                return (int) $this->next_logic[$option];
            }
        }

        return null;
    }
}
