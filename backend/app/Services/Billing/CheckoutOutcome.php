<?php

namespace App\Services\Billing;

use App\Models\PaymentCheckout;

/** CheckoutService::complete sonucu. */
final class CheckoutOutcome
{
    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    public const ALREADY_PROCESSED = 'already_processed';

    public const NOT_FOUND = 'not_found';

    /** Ödeme alındı ama kayıt yazılamadı (Log::critical yazıldı). */
    public const ERROR = 'error';

    public function __construct(
        public readonly string $result,
        public readonly ?PaymentCheckout $checkout = null,
        public readonly ?string $message = null,
    ) {}

    public function is(string $result): bool
    {
        return $this->result === $result;
    }
}
