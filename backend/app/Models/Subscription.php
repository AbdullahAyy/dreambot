<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'client_id', 'plan', 'plan_id', 'billing_period', 'status', 'price',
    'current_period_starts_at', 'current_period_ends_at',
    'cancel_at_period_end', 'payment_provider', 'payment_provider_customer_id',
    'card_brand', 'card_last4', 'card_exp_month', 'card_exp_year',
    'card_token', 'card_user_key',
])]
#[Hidden(['card_token', 'card_user_key'])]
class Subscription extends Model
{
    use HasFactory;

    /**
     * @deprecated plan_id/Plan modeli asıl kaynak — bu const ve `plan`
     * kolonu yalnızca geriye dönük uyumluluk için duruyor.
     */
    public const PLAN_LABELS = [
        'baslangic' => 'Başlangıç',
        'ajans' => 'Ajans',
        'kurumsal' => 'Kurumsal',
    ];

    public const BILLING_PERIOD_LABELS = [
        'monthly' => 'Aylık',
        'yearly' => 'Yıllık',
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

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Abonelik durumu botların aktif kalabilmesi için yeterli mi —
     * `trialing` deneme süresinde olduğu için de aktif sayılır, yalnızca
     * `past_due`/`canceled` pasif kabul edilir. bkz. booted() (status bu
     * ikisine düşünce client'ın tüm botları otomatik pasife çekilir) ve
     * BotController (bu false iken bot tekrar elle aktif edilemez).
     */
    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trialing'], true) && ! $this->hasLapsedAfterCancel();
    }

    /**
     * İptal edilmiş ve ödenmiş dönemi bitmiş, ama ExpireCanceledSubscriptions
     * henüz `canceled`'a çekmemiş abonelik — komut saatlik çalıştığı için
     * aradaki sürede de ücretsiz kullanım olmasın diye okuma anında da
     * pasif sayılır (yol-haritasi.md B1).
     */
    public function hasLapsedAfterCancel(): bool
    {
        return $this->cancel_at_period_end
            && $this->current_period_ends_at !== null
            && $this->current_period_ends_at->isPast();
    }

    /**
     * Abonelik pasif bir duruma (past_due/canceled) düştüğünde client'ın
     * TÜM botları otomatik pasife çekilir — hem ChargeDueSubscriptions'ın
     * tahsilat başarısızlığında hem de ileride eklenecek başka status
     * değişim yollarında (ör. manuel iptal finalize eden bir komut) tek
     * bir yerden garanti altına alınsın diye model event'i kullanılıyor.
     */
    protected static function booted(): void
    {
        static::updated(function (self $subscription): void {
            if (! $subscription->wasChanged('status') || $subscription->isActive()) {
                return;
            }

            $subscription->client->bots()->where('is_active', true)->update(['is_active' => false]);
        });
    }

    /**
     * `plan` kolonu (eski string enum) zaten raw attribute olarak var —
     * Eloquent'te attribute'lar relation'lardan önce çözüldüğü için ilişki
     * `plan()` adıyla tanımlanırsa `$subscription->plan` hiçbir zaman bu
     * ilişkiye ulaşamaz, hep eski string'i döner. Çakışmayı önlemek için
     * ilişki bilerek farklı adlandırıldı.
     *
     * @return BelongsTo<Plan, $this>
     */
    public function pricingPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /** @return HasMany<SubscriptionPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * @deprecated plan_id/Plan modeli asıl kaynak, bkz. pricingPlan().
     */
    protected function planLabel(): Attribute
    {
        return Attribute::get(fn () => self::PLAN_LABELS[$this->plan] ?? $this->plan);
    }

    protected function billingPeriodLabel(): Attribute
    {
        return Attribute::get(fn () => self::BILLING_PERIOD_LABELS[$this->billing_period] ?? $this->billing_period);
    }

    /**
     * Yenileme dönemi kaç ay ilerletilir — aylık plan 1, yıllık plan 12 ay.
     */
    public function renewalIntervalMonths(): int
    {
        return $this->billing_period === 'yearly' ? 12 : 1;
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
