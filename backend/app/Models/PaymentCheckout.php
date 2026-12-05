<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Başlatılmış bir iyzico Checkout Form denemesi (Faz 3b). Callback ve
 * webhook bu kayda token ile düşer; `status` pending değilse işlem zaten
 * sonuçlanmıştır (bkz. App\Services\Billing\CheckoutService::complete).
 *
 * @property Carbon|null $completed_at
 */
#[Fillable([
    'subscription_id', 'client_id', 'purpose', 'plan_id', 'billing_period', 'amount',
    'conversation_id', 'token', 'status', 'completed_via', 'completed_at', 'failure_reason',
])]
class PaymentCheckout extends Model
{
    public const SUBSCRIBE = 'subscribe';

    /** Kart değiştirme: 1 TL doğrulama tahsilatı, hemen iptal edilir. */
    public const CARD_UPDATE = 'card_update';

    /** past_due abonelikte yeni kartla gecikmiş yenilemenin ödenmesi. */
    public const RECOVERY = 'recovery';

    public const PENDING = 'pending';

    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
