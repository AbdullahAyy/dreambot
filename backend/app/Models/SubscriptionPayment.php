<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'subscription_id', 'client_id', 'amount', 'currency', 'status', 'type',
    'iyzico_payment_id', 'conversation_id', 'failure_reason', 'raw_response', 'paid_at',
])]
class SubscriptionPayment extends Model
{
    public const INITIAL = 'initial';

    public const RENEWAL = 'renewal';

    public const UPGRADE = 'upgrade';

    public const CARD_VERIFICATION = 'card_verification';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'raw_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
