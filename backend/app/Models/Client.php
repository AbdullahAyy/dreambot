<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'company_name', 'website_url', 'sector', 'description', 'ai_tone', 'ai_extra_info', 'social_links',
    'billing_type', 'legal_name', 'tax_number', 'tax_office',
    'billing_address', 'billing_city', 'billing_district', 'billing_postal_code', 'billing_phone',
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

    /** @return HasMany<Bot, $this> */
    public function bots(): HasMany
    {
        return $this->hasMany(Bot::class);
    }

    /** @return HasManyThrough<ChatSession, Bot, $this> */
    public function sessions(): HasManyThrough
    {
        return $this->hasManyThrough(ChatSession::class, Bot::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Package, $this> */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    /** @return HasOne<Subscription, $this> */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /**
     * Zorunlu onboarding'in 1. adımı: fatura bilgileri (bkz.
     * Panel\ProfileController) tamamen doldurulmuş mu — burada
     * kullanılan alan listesi ProfileController::update()'daki
     * validasyon kurallarıyla birebir aynı tutulmalı.
     *
     * İstisna: billing_phone formda zorunlu ama burada kontrol edilmiyor —
     * alan sonradan eklendi ve mevcut aktif müşterilerin panelden
     * kilitlenmemesi için onlardan bir sonraki profil kaydında isteniyor.
     */
    public function hasCompletedBillingProfile(): bool
    {
        if (blank($this->company_name) || blank($this->billing_type) || blank($this->legal_name)
            || blank($this->tax_number) || blank($this->billing_address) || blank($this->billing_city)
            || blank($this->billing_district) || blank($this->billing_postal_code)) {
            return false;
        }

        if ($this->billing_type === 'company' && blank($this->tax_office)) {
            return false;
        }

        return true;
    }

    /**
     * Zorunlu onboarding'in 2. adımı: ödemesi tamamlanmış, aktif bir
     * abonelik — sadece plan seçmiş olmak (trialing) yeterli değil.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscription?->status === 'active'
            && ! $this->subscription->hasLapsedAfterCancel();
    }

    public function isFullyOnboarded(): bool
    {
        return $this->hasCompletedBillingProfile() && $this->hasActiveSubscription();
    }

    /**
     * Planın özellik/yetki bayrağı — bkz. Plan::TOGGLEABLE_FEATURES.
     * Aboneliği veya planı olmayan (henüz onboard olmamış) bir client
     * için de varsayılan `true` döner, bkz. Plan::hasFeature().
     */
    public function hasFeature(string $key): bool
    {
        return $this->subscription?->pricingPlan?->hasFeature($key) ?? true;
    }
}
