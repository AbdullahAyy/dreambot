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
        ]);
    }

    /** Saklı kartla başarılı yenileme: dönem bir aralık ileri alınır. */
    public function renew(Subscription $subscription, float $amount): void
    {
        $this->assertStatus($subscription, [Subscription::ACTIVE, Subscription::PAST_DUE]);

        $from = $subscription->current_period_ends_at ?? now();

        $this->transition($subscription, Subscription::ACTIVE, [
            'price' => $amount,
            'current_period_starts_at' => $from,
            'current_period_ends_at' => $from->copy()->addMonthsNoOverflow(self::months((string) $subscription->billing_period)),
        ]);
    }

    /** Yenileme tahsilatı başarısız. Zaten past_due ise durum değişmez. */
    public function markPastDue(Subscription $subscription): void
    {
        if ($subscription->status === Subscription::PAST_DUE) {
            return;
        }

        $this->transition($subscription, Subscription::PAST_DUE);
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
