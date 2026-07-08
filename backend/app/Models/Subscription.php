<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'client_id', 'plan', 'status', 'price', 'current_period_starts_at', 'current_period_ends_at',
    'cancel_at_period_end', 'payment_provider', 'payment_provider_customer_id',
    'card_brand', 'card_last4', 'card_exp_month', 'card_exp_year',
])]
class Subscription extends Model
{
    use HasFactory;

    public const PLAN_LABELS = [
        'baslangic' => 'Başlangıç',
        'ajans' => 'Ajans',
        'kurumsal' => 'Kurumsal',
    ];

    public const STATUS_LABELS = [
        'trialing' => 'Deneme Süresi',
        'active' => 'Aktif',
        'past_due' => 'Ödeme Gecikti',
        'canceled' => 'İptal Edildi',
    ];

    public const STATUS_CLASSES = [
        'trialing' => 'bg-amber-500/10 text-amber-400',
        'active' => 'bg-emerald-500/10 text-emerald-400',
        'past_due' => 'bg-rose-500/10 text-rose-400',
        'canceled' => 'bg-[var(--card2)] text-[var(--muted)]',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'cancel_at_period_end' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    protected function planLabel(): Attribute
    {
        return Attribute::get(fn () => self::PLAN_LABELS[$this->plan] ?? $this->plan);
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => self::STATUS_LABELS[$this->status] ?? $this->status);
    }

    protected function statusClass(): Attribute
    {
        return Attribute::get(fn () => self::STATUS_CLASSES[$this->status] ?? 'bg-[var(--card2)] text-[var(--muted)]');
    }

    /**
     * Kayıtlı bir ödeme yöntemi var mı — hiçbir zaman ham kart numarası
     * tutulmaz, sadece sağlayıcının döndürdüğü marka/son 4 hane/son kullanma.
     */
    public function hasPaymentMethod(): bool
    {
        return ! is_null($this->card_last4);
    }

    protected function cardExpiry(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->card_exp_month || ! $this->card_exp_year) {
                return null;
            }

            return sprintf('%02d/%02d', $this->card_exp_month, $this->card_exp_year % 100);
        });
    }
}
