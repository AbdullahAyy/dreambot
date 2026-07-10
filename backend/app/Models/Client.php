<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'company_name', 'website_url', 'sector', 'description', 'ai_tone', 'social_links',
    'billing_type', 'legal_name', 'tax_number', 'tax_office',
    'billing_address', 'billing_city', 'billing_district', 'billing_postal_code',
])]
class Client extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
        ];
    }

    public function bots(): HasMany
    {
        return $this->hasMany(Bot::class);
    }

    public function sessions(): HasManyThrough
    {
        return $this->hasManyThrough(ChatSession::class, Bot::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }
}
