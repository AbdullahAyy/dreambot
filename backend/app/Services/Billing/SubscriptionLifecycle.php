<?php

namespace App\Services\Billing;

use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Abonelik durum makinesinin TEK yazarı (yol-haritasi.md Faz 3.2). Controller,
 * komut ve callback'ler `status` alanını doğrudan yazmaz; bu sınıfın
 * metotlarını çağırır. Model, bu sınıf dışından gelen durum değişikliğini
 * reddeder (bkz. Subscription::applyTransition).
 *
 * Durumlar ve geçişler: docs/architecture.md → "Abonelik durum makinesi".
 *
 * Pasif bir duruma (past_due, canceled, expired) geçişte client'ın aktif
 * botları duraklatılır (`paused_at`); aktif bir duruma dönüşte yalnızca
 * duraklatılmış ve superadmin tarafından banlanmamış botlar geri açılır.
 */
class SubscriptionLifecycle
{
    public const TRIAL_DAYS = 14;

    /**
     * Dunning (B7): ilk başarısız yenilemeden sonraki tekrar denemeler,
     * ilk başarısızlık gününden itibaren gün olarak. Sonuncusu da
     * başarısız olursa abonelik `canceled` olur.
     */
    public const DUNNING_RETRY_DAYS = [1, 3, 7];

    /** @var array<string, list<string>> mevcut durum => gidilebilecek durumlar */
    public const TRANSITIONS = [
        Subscription::TRIALING => [Subscription::ACTIVE, Subscription::EXPIRED],
        Subscription::ACTIVE => [Subscription::ACTIVE, Subscription::PAST_DUE, Subscription::CANCEL_SCHEDULED],
        Subscription::PAST_DUE => [Subscription::ACTIVE, Subscription::CANCELED],
        Subscription::CANCEL_SCHEDULED => [Subscription::ACTIVE, Subscription::CANCELED],
        Subscription::CANCELED => [Subscription::ACTIVE],
        Subscription::EXPIRED => [Subscription::ACTIVE],
    ];

    /**
     * Kartsız deneme süresini başlatır (K6). Client'ın zaten bir aboneliği
     * varsa (deneme kullanılmış ya da ödemeli) yenisi açılmaz, mevcut döner.
     */
    public function startTrial(Client $client): Subscription
    {
        $existing = $client->subscription()->first();

        if ($existing) {
            return $existing;
        }

        $subscription = new Subscription(['client_id' => $client->id]);
        $subscription->applyTransition(Subscription::TRIALING, [
            'trial_ends_at' => now()->addDays(self::TRIAL_DAYS),
        ]);

        $client->setRelation('subscription', $subscription);

        return $subscription;
    }

    /**
     * Başarılı ilk ödeme / yeniden abonelik (Checkout Form). Deneme süresi
     * bitmeden ödeyen müşterinin kalan deneme günleri yanmaz: dönem deneme
     * bitişinden itibaren sayılır.
     *
     * @param  array<string, mixed>  $card  card_token, card_user_key, card_brand, card_last4
     */
    public function activate(Subscription $subscription, Plan $plan, string $billingPeriod, float $amount, array $card = []): void
    {
        $periodStart = now();
        $base = $subscription->status === Subscription::TRIALING && $subscription->trial_ends_at?->isFuture()
            ? $subscription->trial_ends_at
            : $periodStart;

        $this->transition($subscription, Subscription::ACTIVE, [
            ...$card,
            'plan_id' => $plan->id,
            'billing_period' => $billingPeriod,
            'price' => $amount,
            'payment_provider' => 'iyzico',
            'current_period_starts_at' => $periodStart,
            'current_period_ends_at' => $base->copy()->addMonthsNoOverflow(self::months($billingPeriod)),
            ...self::clearedCancellation(),
            ...self::clearedDunning(),
            ...self::clearedPlanChanges(),
        ]);
    }

    /**
     * Başarılı yenileme (saklı kartla ya da past_due'da yeni kartla).
     * active: dönem kaldığı yerden bir aralık ileri alınır. past_due:
     * hizmet duraklatılmış olduğu için yeni dönem ödeme anında başlar.
     * Bekleyen downgrade ve bildirilmiş fiyat değişikliği burada uygulanır.
     *
     * @param  array<string, mixed>  $card  past_due'da yeni kartla ödendiyse
     */
    public function renew(Subscription $subscription, RenewalQuote $quote, array $card = []): void
    {
        $this->assertStatus($subscription, [Subscription::ACTIVE, Subscription::PAST_DUE]);

        $from = $subscription->status === Subscription::PAST_DUE
            ? now()
            : ($subscription->current_period_ends_at ?? now());

        $this->transition($subscription, Subscription::ACTIVE, [
            ...$card,
            'plan_id' => $quote->plan->id,
            'billing_period' => $quote->billingPeriod,
            'price' => $quote->price,
            'credit_balance' => round((float) $subscription->credit_balance - $quote->creditUsed, 2),
            'current_period_starts_at' => $from,
            'current_period_ends_at' => $from->copy()->addMonthsNoOverflow(self::months($quote->billingPeriod)),
            ...($quote->appliesNextPrice || $quote->appliesPendingPlan ? ['next_price' => null, 'next_price_applies_from' => null] : []),
            'pending_plan_id' => null,
            'pending_billing_period' => null,
            ...self::clearedDunning(),
        ]);
    }

    /**
     * Yenileme tahsilatı başarısız. active → past_due ve dunning başlar;
     * zaten past_due ise bu bir tekrar denemenin başarısızlığıdır: sıradaki
     * deneme planlanır ya da denemeler bittiyse abonelik `canceled` olur.
     *
     * @return bool abonelik bu çağrıyla iptal edildiyse true
     */
    public function markPastDue(Subscription $subscription): bool
    {
        if ($subscription->status !== Subscription::PAST_DUE) {
            $failedAt = now();
            $this->transition($subscription, Subscription::PAST_DUE, [
                'payment_failed_at' => $failedAt,
                'dunning_attempts' => 0,
                'next_retry_at' => $failedAt->copy()->startOfDay()->addDays(self::DUNNING_RETRY_DAYS[0]),
            ]);

            return false;
        }

        $attempts = $subscription->dunning_attempts + 1;

        if ($attempts >= count(self::DUNNING_RETRY_DAYS)) {
            $this->transition($subscription, Subscription::CANCELED, [
                'dunning_attempts' => $attempts,
                'next_retry_at' => null,
                'canceled_at' => now(),
                'cancellation_reason' => 'Ödeme alınamadı ('.count(self::DUNNING_RETRY_DAYS).' tekrar deneme başarısız).',
            ]);

            return true;
        }

        $failedAt = $subscription->payment_failed_at ?? now();
        $this->write($subscription, [
            'dunning_attempts' => $attempts,
            'next_retry_at' => $failedAt->copy()->startOfDay()->addDays(self::DUNNING_RETRY_DAYS[$attempts]),
        ]);

        return false;
    }

    /** Upgrade (B5): hemen uygulanır, yeni dönem bugünden başlar. */
    public function changePlan(Subscription $subscription, PlanChangeQuote $quote): void
    {
        $this->assertStatus($subscription, [Subscription::ACTIVE]);

        if (! $quote->isUpgrade() || ! $quote->newPeriodEndsAt) {
            throw InvalidSubscriptionTransition::because('Yalnızca upgrade hemen uygulanır.');
        }

        $this->transition($subscription, Subscription::ACTIVE, [
            'plan_id' => $quote->plan->id,
            'billing_period' => $quote->billingPeriod,
            'price' => $quote->price,
            'credit_balance' => $quote->remainingCredit,
            'current_period_starts_at' => $quote->effectiveAt,
            'current_period_ends_at' => $quote->newPeriodEndsAt,
            ...self::clearedPlanChanges(),
        ]);
    }

    /** Downgrade (B5): dönem sonunda, yenilemede uygulanır. */
    public function schedulePlanChange(Subscription $subscription, PlanChangeQuote $quote): void
    {
        $this->assertStatus($subscription, [Subscription::ACTIVE]);

        if (! $quote->isDowngrade()) {
            throw InvalidSubscriptionTransition::because('Yalnızca downgrade dönem sonuna planlanır.');
        }

        $this->write($subscription, [
            'pending_plan_id' => $quote->plan->id,
            'pending_billing_period' => $quote->billingPeriod,
        ]);
    }

    public function cancelScheduledPlanChange(Subscription $subscription): void
    {
        $this->write($subscription, ['pending_plan_id' => null, 'pending_billing_period' => null]);
    }

    /** @param  array<string, mixed>  $card */
    public function updateCard(Subscription $subscription, array $card): void
    {
        $this->write($subscription, $card);
    }

    /**
     * Fiyat değişikliği bildirimi (B6): yeni fiyat `$appliesFrom` tarihinden
     * sonraki ilk yenilemede uygulanır. Kilitli fiyatla aynıysa bekleyen
     * değişiklik temizlenir.
     */
    public function scheduleNextPrice(Subscription $subscription, float $price, Carbon $appliesFrom): void
    {
        $this->write($subscription, round($price, 2) === round((float) $subscription->price, 2)
            ? ['next_price' => null, 'next_price_applies_from' => null]
            : ['next_price' => $price, 'next_price_applies_from' => $appliesFrom]);
    }

    /** Kullanıcı iptal etti: dönem sonuna kadar hizmet sürer. */
    public function scheduleCancellation(Subscription $subscription, ?string $reason = null): void
    {
        $this->transition($subscription, Subscription::CANCEL_SCHEDULED, [
            'cancel_requested_at' => now(),
            'cancellation_reason' => filled($reason) ? mb_substr(trim($reason), 0, 500) : null,
        ]);
    }

    /** İptali geri alma: yalnızca ödenmiş dönem bitmeden. */
    public function resume(Subscription $subscription): void
    {
        $this->assertStatus($subscription, [Subscription::CANCEL_SCHEDULED]);

        if (! $subscription->current_period_ends_at?->isFuture()) {
            throw InvalidSubscriptionTransition::because('Dönem sona erdiği için iptal geri alınamaz.');
        }

        $this->transition($subscription, Subscription::ACTIVE, self::clearedCancellation());
    }

    /** Planlanmış iptalin dönemi bitti. */
    public function endCanceled(Subscription $subscription): void
    {
        $this->assertStatus($subscription, [Subscription::CANCEL_SCHEDULED]);

        $this->transition($subscription, Subscription::CANCELED, ['canceled_at' => now()]);
    }

    /** Deneme süresi ödeme yapılmadan bitti. */
    public function expireTrial(Subscription $subscription): void
    {
        $this->assertStatus($subscription, [Subscription::TRIALING]);

        $this->transition($subscription, Subscription::EXPIRED);
    }

    public function canTransition(Subscription $subscription, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$subscription->status] ?? [], true);
    }

    /** @param  array<string, mixed>  $attributes */
    private function transition(Subscription $subscription, string $to, array $attributes = []): void
    {
        if (! $this->canTransition($subscription, $to)) {
            throw InvalidSubscriptionTransition::between((string) $subscription->status, $to);
        }

        DB::transaction(function () use ($subscription, $to, $attributes) {
            $subscription->applyTransition($to, $attributes);

            // Karar hedef duruma göre: süresi dolmuş bir iptal/deneme okuma
            // anında zaten pasif sayıldığı için "önceden aktif miydi" diye
            // bakmak botları hiç duraklatmazdı. İki işlem de tekrarlanabilir.
            if (in_array($to, Subscription::SERVICE_STATUSES, true)) {
                $this->resumePausedBots($subscription);
            } else {
                $this->pauseBots($subscription);
            }
        });
    }

    /** @param  list<string>  $allowed */
    private function assertStatus(Subscription $subscription, array $allowed): void
    {
        if (! in_array($subscription->status, $allowed, true)) {
            throw InvalidSubscriptionTransition::because(
                "Bu işlem '{$subscription->status}' durumundaki abonelikte yapılamaz.",
            );
        }
    }

    private function pauseBots(Subscription $subscription): void
    {
        $subscription->client->bots()
            ->where('is_active', true)
            ->update(['is_active' => false, 'paused_at' => now()]);
    }

    /** Duraklatılmış botları açar; superadmin'in banladıkları kapalı kalır. */
    private function resumePausedBots(Subscription $subscription): void
    {
        $bots = $subscription->client->bots()->whereNotNull('paused_at');

        (clone $bots)->whereNull('banned_at')->update(['is_active' => true, 'paused_at' => null]);
        (clone $bots)->whereNotNull('banned_at')->update(['paused_at' => null]);
    }

    /**
     * Durum değiştirmeyen alanlar (dunning sayacı, bekleyen plan, kart).
     *
     * @param  array<string, mixed>  $attributes
     */
    private function write(Subscription $subscription, array $attributes): void
    {
        $subscription->forceFill($attributes)->save();
    }

    /** @return array<string, mixed> */
    private static function clearedDunning(): array
    {
        return ['payment_failed_at' => null, 'dunning_attempts' => 0, 'next_retry_at' => null];
    }

    /** @return array<string, null> */
    private static function clearedPlanChanges(): array
    {
        return [
            'pending_plan_id' => null, 'pending_billing_period' => null,
            'next_price' => null, 'next_price_applies_from' => null,
        ];
    }

    /** @return array<string, null> */
    private static function clearedCancellation(): array
    {
        return ['cancel_requested_at' => null, 'cancellation_reason' => null, 'canceled_at' => null];
    }

    public static function months(string $billingPeriod): int
    {
        return $billingPeriod === 'yearly' ? 12 : 1;
    }

    /** Deneme süresinin bitişine kalan tam gün (geçmişse 0). */
    public static function daysLeft(?Carbon $until): int
    {
        return $until && $until->isFuture() ? (int) ceil(now()->diffInMinutes($until) / 1440) : 0;
    }
}
