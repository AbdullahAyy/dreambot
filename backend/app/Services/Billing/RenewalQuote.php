<?php

namespace App\Services\Billing;

use App\Models\Plan;

/** Bir yenilemede uygulanacak plan, dönem ve tutarlar (bkz. Pricing::renewal). */
final class RenewalQuote
{
    public function __construct(
        public readonly Plan $plan,
        public readonly string $billingPeriod,
        /** Yeni dönem için kilitlenecek liste fiyatı. */
        public readonly float $price,
        /** Bu yenilemede kullanılan kredi bakiyesi. */
        public readonly float $creditUsed,
        /** Karttan çekilecek tutar (price - creditUsed). */
        public readonly float $charge,
        public readonly bool $appliesPendingPlan,
        public readonly bool $appliesNextPrice,
    ) {}
}
