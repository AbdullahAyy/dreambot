<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['bot_id', 'flow_id', 'visitor_hash', 'ip_hash', 'started_at', 'completed_at', 'status', 'last_question_id'])]
class ChatSession extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Bot, $this> */
    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    /** @return BelongsTo<QuestionFlow, $this> */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(QuestionFlow::class, 'flow_id');
    }

    /** @return BelongsTo<Question, $this> */
    public function lastQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'last_question_id');
    }

    /** @return HasMany<ChatSessionAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(ChatSessionAnswer::class);
    }

    /** @return HasMany<ChatSessionEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ChatSessionEvent::class);
    }

    /** @return HasOne<Offer, $this> */
    public function offer(): HasOne
    {
        return $this->hasOne(Offer::class);
    }
}
