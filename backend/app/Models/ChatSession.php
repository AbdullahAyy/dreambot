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

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function flow(): BelongsTo
    {
        return $this->belongsTo(QuestionFlow::class, 'flow_id');
    }

    public function lastQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'last_question_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ChatSessionAnswer::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ChatSessionEvent::class);
    }

    public function offer(): HasOne
    {
        return $this->hasOne(Offer::class);
    }
}
