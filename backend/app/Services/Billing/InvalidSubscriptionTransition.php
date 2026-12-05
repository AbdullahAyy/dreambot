<?php

namespace App\Services\Billing;

use LogicException;

/** İzin verilmeyen bir abonelik durum geçişi (bkz. SubscriptionLifecycle::TRANSITIONS). */
class InvalidSubscriptionTransition extends LogicException
{
    public static function between(string $from, string $to): self
    {
        return new self("Abonelik '{$from}' durumundan '{$to}' durumuna geçemez.");
    }

    public static function because(string $message): self
    {
        return new self($message);
    }
}
