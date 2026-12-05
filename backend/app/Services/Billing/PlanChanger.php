<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Iyzico\IyzicoGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Plan/dönem değişikliğini uygular (B5). Hesap Pricing::planChange'te.
 * Upgrade farkı saklı kartla (3DS'siz) tahsil edilir; tahsilat başarısızsa
 * abonelik değişmez ve past_due'ya da düşmez (mevcut dönem ödenmiş).
 */
class PlanChanger
{
    public function __construct(
        private readonly Pricing $pricing,
        private readonly SubscriptionLifecycle $lifecycle,
        private readonly IyzicoGateway $iyzico,
    ) {}

    /**
     * @return array{ok: bool, quote: PlanChangeQuote, error?: string}
     */
    public function change(Subscription $subscription, Plan $plan, string $billingPeriod): array
    {
        $quote = $this->pricing->planChange($subscription, $plan, $billingPeriod);

        if ($subscription->status !== Subscription::ACTIVE) {
            return ['ok' => false, 'quote' => $quote, 'error' => 'Plan yalnızca aktif bir abonelikte değiştirilebilir.'];
        }

        if ($quote->direction === PlanChangeQuote::NONE) {
            return ['ok' => false, 'quote' => $quote, 'error' => 'Zaten bu plandasınız.'];
        }

        if ($quote->isDowngrade()) {
            $this->lifecycle->schedulePlanChange($subscription, $quote);

            return ['ok' => true, 'quote' => $quote];
        }

        if ($quote->charge > 0 && ! $subscription->hasStoredCard()) {
            return ['ok' => false, 'quote' => $quote, 'error' => 'Kayıtlı kart bulunamadı. Önce kartınızı güncelleyin.'];
        }

        if ($quote->charge <= 0) {
            $this->lifecycle->changePlan($subscription, $quote);

            return ['ok' => true, 'quote' => $quote];
        }

        $conversationId = 'upgrade-'.$subscription->id.'-'.Str::lower(Str::random(12));

        try {
            $payment = $this->iyzico->chargeStoredCard($subscription, $quote->charge, $conversationId, $plan, $billingPeriod);
            $succeeded = $payment->getStatus() === 'success';
            $error = $payment->getErrorMessage();
        } catch (Throwable $e) {
            $succeeded = false;
            $error = $e->getMessage();
        }

        if (! $succeeded) {
            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'client_id' => $subscription->client_id,
                'amount' => $quote->charge,
                'status' => 'failed',
                'type' => SubscriptionPayment::UPGRADE,
                'conversation_id' => $conversationId,
                'failure_reason' => mb_substr((string) $error, 0, 255),
            ]);

            return ['ok' => false, 'quote' => $quote, 'error' => 'Ödeme alınamadı: '.($error ?: 'Bilinmeyen hata')];
        }

        try {
            DB::transaction(function () use ($subscription, $quote, $conversationId, $payment) {
                SubscriptionPayment::create([
                    'subscription_id' => $subscription->id,
                    'client_id' => $subscription->client_id,
                    'amount' => $quote->charge,
                    'status' => 'succeeded',
                    'type' => SubscriptionPayment::UPGRADE,
                    'iyzico_payment_id' => $payment->getPaymentId(),
                    'conversation_id' => $conversationId,
                    'paid_at' => now(),
                ]);

                $this->lifecycle->changePlan($subscription, $quote);
            });
        } catch (Throwable $e) {
            Log::critical('Upgrade tahsilatı başarılı ama kayıt transaction\'ı geri alındı; elle eşleştirme gerekiyor.', [
                'iyzico_payment_id' => $payment->getPaymentId(),
                'conversation_id' => $conversationId,
                'subscription_id' => $subscription->id,
                'amount' => $quote->charge,
                'exception' => $e->getMessage(),
            ]);

            return ['ok' => false, 'quote' => $quote, 'error' => 'Ödemeniz alındı ancak plan değiştirilirken bir sorun oluştu. Ekibimiz bilgilendirildi.'];
        }

        return ['ok' => true, 'quote' => $quote];
    }
}
