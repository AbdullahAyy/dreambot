<?php

namespace Tests\Concerns;

use App\Models\PaymentCheckout;
use App\Models\Plan;
use App\Models\Subscription;

/** Kullanıcının iyzico formunu açtığı, sonucun henüz gelmediği checkout. */
trait CreatesCheckouts
{
    protected function pendingCheckout(
        Subscription $subscription,
        ?Plan $plan = null,
        ?string $billingPeriod = 'monthly',
        string $token = 'tok',
        string $purpose = PaymentCheckout::SUBSCRIBE,
        ?float $amount = null,
    ): PaymentCheckout {
        return PaymentCheckout::create([
            'subscription_id' => $subscription->id,
            'client_id' => $subscription->client_id,
            'purpose' => $purpose,
            'plan_id' => $plan?->id,
            'billing_period' => $plan ? $billingPeriod : null,
            'amount' => $amount ?? ($plan ? $plan->priceFor((string) $billingPeriod) : 1.00),
            'conversation_id' => 'chk-'.$subscription->id.'-'.$token,
            'token' => $token,
        ]);
    }
}
