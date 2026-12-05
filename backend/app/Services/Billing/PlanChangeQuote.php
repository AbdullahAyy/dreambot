<?php

namespace App\Services\Billing;

use App\Models\Plan;
use Illuminate\Support\Carbon;

/** Plan/dönem değişikliğinin önizlemesi ve uygulanacak değerler (bkz. Pricing::planChange). */
final class PlanChangeQuote
{
    public const UPGRADE = 'upgrade';

    public const DOWNGRADE = 'downgrade';

    public const NONE = 'none';

    public function __construct(
        public readonly string $direction,
        public readonly Plan $plan,
        public readonly string $billingPeriod,
        /** Yeni planın liste fiyatı (yeni dönem için kilitlenir). */
        public readonly float $price,
        /** Mevcut dönemin kullanılmamış kısmının değeri. */
        public readonly float $unusedCredit,
        /** Mevcut kredi bakiyesi. */
        public readonly float $existingCredit,
        /** Upgrade'de bugün karttan çekilecek tutar. */
        public readonly float $charge,
        /** Upgrade sonrası kalan kredi bakiyesi. */
        public readonly float $remainingCredit,
        /** Değişikliğin yürürlüğe girdiği an (upgrade: şimdi, downgrade: dönem sonu). */
        public readonly Carbon $effectiveAt,
        /** Upgrade'de yeni dönemin bitişi. */
        public readonly ?Carbon $newPeriodEndsAt,
    ) {}

    public function isUpgrade(): bool
    {
        return $this->direction === self::UPGRADE;
    }

    public function isDowngrade(): bool
    {
        return $this->direction === self::DOWNGRADE;
    }
}
