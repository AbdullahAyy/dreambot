<?php

namespace App\Services\Billing;

use App\Mail\Billing\PriceChangeMail;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Fiyat kilidi (B6): plan fiyatı değişince mevcut aboneler kilitli
 * fiyatlarıyla devam eder. Her abonede yeni fiyat `next_price` olarak
 * planlanır ve e-postayla bildirilir.
 *
 * - Artış: bildirimden en az 30 gün sonra başlayan ilk yenilemede.
 * - İndirim: sıradaki yenilemede (bekletmenin müşteriye faydası yok).
 *
 * Yeni aboneler zaten planın güncel fiyatıyla başlar.
 */
class PriceChangeNotifier
{
    public function __construct(private readonly SubscriptionLifecycle $lifecycle) {}

    public function planPriceChanged(Plan $plan, string $billingPeriod, float $newPrice): int
    {
        $notified = 0;

        Subscription::query()
            ->with('client.users')
            ->where('plan_id', $plan->id)
            ->where('billing_period', $billingPeriod)
            ->whereIn('status', [Subscription::ACTIVE, Subscription::PAST_DUE, Subscription::CANCEL_SCHEDULED])
            ->each(function (Subscription $subscription) use ($newPrice, &$notified) {
                $oldPrice = (float) $subscription->price;

                if (round($oldPrice, 2) === round($newPrice, 2)) {
                    $this->lifecycle->scheduleNextPrice($subscription, $newPrice, now());

                    return;
                }

                $appliesFrom = $newPrice > $oldPrice ? now()->addDays(Pricing::PRICE_INCREASE_NOTICE_DAYS) : now();
                $this->lifecycle->scheduleNextPrice($subscription, $newPrice, $appliesFrom);

                $recipients = $subscription->client->users->where('role', 'user')->pluck('email')->filter();
                if ($recipients->isNotEmpty()) {
                    Mail::to($recipients->all())->queue(new PriceChangeMail(
                        $subscription,
                        $oldPrice,
                        $newPrice,
                        self::firstRenewalOnOrAfter($subscription, $appliesFrom),
                    ));
                }

                $notified++;
            });

        return $notified;
    }

    /** Yeni fiyatın uygulanacağı yenileme tarihi. */
    public static function firstRenewalOnOrAfter(Subscription $subscription, Carbon $appliesFrom): Carbon
    {
        $renewal = ($subscription->current_period_ends_at ?? now())->copy();
        $months = SubscriptionLifecycle::months((string) $subscription->billing_period);

        while ($renewal->lessThan($appliesFrom)) {
            $renewal->addMonthsNoOverflow($months);
        }

        return $renewal;
    }
}
