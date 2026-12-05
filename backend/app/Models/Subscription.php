<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property string|null $status
 * @property string|null $billing_period
 * @property Carbon|null $current_period_starts_at
 * @property Carbon|null $current_period_ends_at
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $trial_reminder_3d_sent_at
 * @property Carbon|null $trial_reminder_1d_sent_at
 * @property Carbon|null $cancel_requested_at
 * @property string|null $cancellation_reason
 * @property Carbon|null $canceled_at
 * @property Carbon|null $next_price_applies_from
 * @property Carbon|null $payment_failed_at
 * @property Carbon|null $next_retry_at
 * @property int $dunning_attempts
 * @property string|null $pending_billing_period
 */
#[Fillable([
    'client_id', 'plan', 'plan_id', 'billing_period', 'price',
    'current_period_starts_at', 'current_period_ends_at',
    'payment_provider', 'payment_provider_customer_id',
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

    // Durumlar ve geçişler: App\Services\Billing\SubscriptionLifecycle,
    // docs/architecture.md → "Abonelik durum makinesi".
    public const TRIALING = 'trialing';

    public const ACTIVE = 'active';

    public const PAST_DUE = 'past_due';

    public const CANCEL_SCHEDULED = 'cancel_scheduled';

    public const CANCELED = 'canceled';

    public const EXPIRED = 'expired';

    /** Hizmetin (panel + botlar) sürdüğü durumlar; süre koşulu için bkz. isActive(). */
    public const SERVICE_STATUSES = [self::TRIALING, self::ACTIVE, self::CANCEL_SCHEDULED];

    public const STATUS_LABELS = [
        self::TRIALING => 'Deneme Süresi',
        self::ACTIVE => 'Aktif',
        self::PAST_DUE => 'Ödeme Gecikti',
        self::CANCEL_SCHEDULED => 'İptal Planlandı',
        self::CANCELED => 'İptal Edildi',
        self::EXPIRED => 'Deneme Sona Erdi',
    ];

    public const STATUS_CLASSES = [
        self::TRIALING => 'bg-amber-500/10 text-amber-400',
        self::ACTIVE => 'bg-emerald-500/10 text-emerald-400',
        self::PAST_DUE => 'bg-rose-500/10 text-rose-400',
        self::CANCEL_SCHEDULED => 'bg-amber-500/10 text-amber-400',
        self::CANCELED => 'bg-[var(--card2)] text-[var(--muted)]',
        self::EXPIRED => 'bg-[var(--card2)] text-[var(--muted)]',
    ];

    /** Yalnızca applyTransition() içinde true. */
    private bool $transitioning = false;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'next_price' => 'decimal:2',
            'next_price_applies_from' => 'datetime',
            'credit_balance' => 'decimal:2',
            'payment_failed_at' => 'datetime',
            'next_retry_at' => 'datetime',
            'dunning_attempts' => 'integer',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'trial_reminder_3d_sent_at' => 'datetime',
            'trial_reminder_1d_sent_at' => 'datetime',
            'cancel_requested_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Hizmet (panel + botlar) sürüyor mu. Süre koşulları okuma anında da
     * uygulanır: deneme ya da planlanmış iptal biter bitmez, zamanlanmış
     * komut durumu henüz değiştirmemiş olsa bile ücretsiz kullanım olmaz.
     */
    public function isActive(): bool
    {
        return match ($this->status) {
            self::ACTIVE => true,
            self::TRIALING => (bool) $this->trial_ends_at?->isFuture(),
            self::CANCEL_SCHEDULED => (bool) $this->current_period_ends_at?->isFuture(),
            default => false,
        };
    }

    public function onTrial(): bool
    {
        return $this->status === self::TRIALING && $this->isActive();
    }

    public function isCancelScheduled(): bool
    {
        return $this->status === self::CANCEL_SCHEDULED;
    }

    /**
     * @internal Yalnızca App\Services\Billing\SubscriptionLifecycle çağırır;
     * durum başka bir yoldan yazılırsa booted() hata fırlatır.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function applyTransition(string $status, array $attributes = []): void
    {
        $this->transitioning = true;

        try {
            $this->forceFill([...$attributes, 'status' => $status])->save();
        } finally {
            $this->transitioning = false;
        }
    }

    protected static function booted(): void
    {
        static::updating(function (self $subscription): void {
            if ($subscription->isDirty('status') && ! $subscription->transitioning) {
                throw new LogicException('Abonelik durumu yalnızca SubscriptionLifecycle üzerinden değiştirilebilir.');
            }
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
     * Dönem sonunda geçilecek (downgrade) plan, B5.
     *
     * @return BelongsTo<Plan, $this>
     */
    public function pendingPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'pending_plan_id');
    }

    public function hasStoredCard(): bool
    {
        return filled($this->card_token) && filled($this->card_user_key);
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
