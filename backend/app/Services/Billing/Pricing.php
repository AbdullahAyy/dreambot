<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Carbon;

/**
 * Yenileme ve plan değişikliği tutarları (yol-haritasi.md B5, B6). Hesabın
 * açıklaması: docs/architecture.md → "Fiyat kilidi ve plan değişikliği".
 * Bu sınıf yalnızca hesaplar; hiçbir şey yazmaz.
 */
class Pricing
{
    /** Fiyat artışı bildirimden en az bu kadar gün sonra başlayan ilk yenilemede uygulanır (B6). */
    public const PRICE_INCREASE_NOTICE_DAYS = 30;

    /**
     * Sıradaki yenilemenin tutarı.
     *
     * - Fiyat kilidi: abonelikte saklı `price` kullanılır, planın güncel
     *   fiyatı değil. Bildirilmiş bir fiyat değişikliği (`next_price`)
     *   yenileme tarihi `next_price_applies_from`'a ulaştıysa uygulanır.
     * - Bekleyen downgrade (`pending_plan_id`) varsa yeni dönem o planın
     *   güncel liste fiyatıyla başlar.
     * - Kredi bakiyesi (upgrade'den artan) önce kullanılır.
     */
    public function renewal(Subscription $subscription, ?Carbon $renewalDate = null): RenewalQuote
    {
        $renewalDate ??= $subscription->current_period_ends_at ?? now();
        $pendingPlan = $subscription->pending_plan_id ? $subscription->pendingPlan : null;

        if ($pendingPlan) {
            $period = $subscription->pending_billing_period ?? (string) $subscription->billing_period;
            $price = $pendingPlan->priceFor($period);
            $appliesNextPrice = false;
        } else {
            $period = (string) $subscription->billing_period;
            $appliesNextPrice = $subscription->next_price !== null
                && $subscription->next_price_applies_from !== null
                && $renewalDate->greaterThanOrEqualTo($subscription->next_price_applies_from);
            $price = (float) ($appliesNextPrice ? $subscription->next_price : $subscription->price);
        }

        $creditUsed = min((float) $subscription->credit_balance, $price);

        return new RenewalQuote(
            plan: $pendingPlan ?? $subscription->pricingPlan,
            billingPeriod: $period,
            price: round($price, 2),
            creditUsed: round($creditUsed, 2),
            charge: round($price - $creditUsed, 2),
            appliesPendingPlan: $pendingPlan !== null,
            appliesNextPrice: $appliesNextPrice,
        );
    }

    /**
     * Plan/dönem değişikliği (B5).
     *
     * Yön: yeni planın aylık liste fiyatı yüksekse upgrade, düşükse
     * downgrade. Aynı fiyat seviyesinde (ör. aynı plan) aylık → yıllık
     * upgrade, yıllık → aylık downgrade sayılır.
     *
     * Upgrade hemen uygulanır: mevcut dönemin kullanılmamış kısmı
     * (ödenen fiyat × kalan süre / dönem süresi) ve varsa kredi bakiyesi
     * yeni planın fiyatından düşülür, fark karttan çekilir; yeni dönem
     * bugünden başlar. Kredi yeni fiyatı aşarsa artan kısım kredi
     * bakiyesine yazılır ve sonraki yenilemelerde kullanılır.
     *
     * Downgrade mevcut dönemin sonunda uygulanır, bugün tahsilat yok.
     */
    public function planChange(Subscription $subscription, Plan $plan, string $billingPeriod, ?Carbon $at = null): PlanChangeQuote
    {
        $at ??= now();
        $direction = $this->direction($subscription, $plan, $billingPeriod);
        $price = round($plan->priceFor($billingPeriod), 2);
        $existingCredit = round((float) $subscription->credit_balance, 2);
        $periodEnd = $subscription->current_period_ends_at ?? $at;

        if ($direction !== PlanChangeQuote::UPGRADE) {
            return new PlanChangeQuote(
                direction: $direction,
                plan: $plan,
                billingPeriod: $billingPeriod,
                price: $price,
                unusedCredit: 0.0,
                existingCredit: $existingCredit,
                charge: 0.0,
                remainingCredit: $existingCredit,
                effectiveAt: $periodEnd->copy(),
                newPeriodEndsAt: null,
            );
        }

        $unused = $this->unusedValue($subscription, $at);
        $available = $unused + $existingCredit;

        return new PlanChangeQuote(
            direction: $direction,
            plan: $plan,
            billingPeriod: $billingPeriod,
            price: $price,
            unusedCredit: $unused,
            existingCredit: $existingCredit,
            charge: round(max(0, $price - $available), 2),
            remainingCredit: round(max(0, $available - $price), 2),
            effectiveAt: $at->copy(),
            newPeriodEndsAt: $at->copy()->addMonthsNoOverflow(SubscriptionLifecycle::months($billingPeriod)),
        );
    }

    /**
     * Ödenmiş dönemin kullanılmamış kısmının değeri. Dönem süresi, dönem
     * bitişinden geriye bir fatura aralığı (1 ya da 12 ay) olarak alınır:
     * deneme günleri üzerine eklenmiş ilk dönemde deneme günleri ücretli
     * sayılmaz.
     */
    public function unusedValue(Subscription $subscription, ?Carbon $at = null): float
    {
        $at ??= now();
        $end = $subscription->current_period_ends_at;

        if (! $end || $end->lessThanOrEqualTo($at) || ! $subscription->price) {
            return 0.0;
        }

        $start = $end->copy()->subMonthsNoOverflow(SubscriptionLifecycle::months((string) $subscription->billing_period));
        $total = max(1, $start->diffInSeconds($end));
        $remaining = min($total, $at->diffInSeconds($end));

        return round((float) $subscription->price * $remaining / $total, 2);
    }

    public function direction(Subscription $subscription, Plan $plan, string $billingPeriod): string
    {
        $current = $subscription->pricingPlan;
        $currentPeriod = (string) $subscription->billing_period;

        if (! $current) {
            return PlanChangeQuote::UPGRADE;
        }

        $tier = (float) $plan->monthly_price <=> (float) $current->monthly_price;

        if ($tier !== 0) {
            return $tier > 0 ? PlanChangeQuote::UPGRADE : PlanChangeQuote::DOWNGRADE;
        }

        if ($billingPeriod === $currentPeriod) {
            // Aynı fiyatlı başka bir plan: tahsilat farkı yok, dönem sonunda geçilir.
            return $plan->is($current) ? PlanChangeQuote::NONE : PlanChangeQuote::DOWNGRADE;
        }

        return $billingPeriod === 'yearly' ? PlanChangeQuote::UPGRADE : PlanChangeQuote::DOWNGRADE;
    }
}
