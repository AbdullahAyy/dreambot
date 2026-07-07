<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['client_id', 'name', 'public_key', 'domain', 'is_active', 'mascot_image', 'theme_color', 'welcome_message'])]
class Bot extends Model
{
    use BelongsToClient, HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function questionFlows(): HasMany
    {
        return $this->hasMany(QuestionFlow::class);
    }

    public function chatSessions(): HasMany
    {
        return $this->hasMany(ChatSession::class);
    }

    public function siteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class);
    }

    /**
     * En güncel yayınlanmış (is_active) soru akışı.
     */
    protected function activeFlow(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->questionFlows()
                ->where('is_active', true)
                ->orderByDesc('version')
                ->first(),
        );
    }

    protected function mascotImageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->mascot_image ? Storage::disk('public')->url($this->mascot_image) : null,
        );
    }
}
