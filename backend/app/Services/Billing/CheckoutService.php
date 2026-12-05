<?php

namespace App\Services\Billing;

use App\Models\PaymentCheckout;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Iyzico\IyzicoGateway;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Throwable;

/**
 * iyzico Checkout Form akışı (Faz 3b, B4, B8).
 *
 * start(): bir PaymentCheckout kaydı açar ve iyzico'da formu başlatır.
 * complete(): callback (tarayıcı) ve webhook (iyzico sunucusu) AYNI bu
 * metoda düşer. Hangisi önce gelirse işler; diğeri "zaten işlendi" alır:
 * - checkout satırı transaction içinde kilitlenir (eşzamanlı iki istek
 *   sırayla işlenir) ve `pending` değilse dokunulmaz,
 * - subscription_payments.conversation_id unique'tir (son savunma hattı).
 *
 * Sonuç her zaman iyzico'dan token ile çekilir; webhook gövdesine (imzası
 * doğru olsa da) ödeme sonucu olarak güvenilmez.
 */
class CheckoutService
{
    /** Kart doğrulama tahsilatı (TL); başarılı olunca hemen iptal edilir. */
    public const CARD_VERIFICATION_AMOUNT = 1.00;

    public function __construct(
        private readonly IyzicoGateway $iyzico,
        private readonly SubscriptionLifecycle $lifecycle,
        private readonly Pricing $pricing,
    ) {}

    /** @return array{PaymentCheckout, CheckoutFormInitialize} */
    public function start(Subscription $subscription, string $purpose, ?Plan $plan = null, ?string $billingPeriod = null): array
    {
        $amount = match ($purpose) {
            PaymentCheckout::SUBSCRIBE => $plan?->priceFor((string) $billingPeriod) ?? 0.0,
            PaymentCheckout::RECOVERY => $this->pricing->renewal($subscription, now())->charge,
            PaymentCheckout::CARD_UPDATE => self::CARD_VERIFICATION_AMOUNT,
            default => throw new \InvalidArgumentException("Bilinmeyen checkout amacı: {$purpose}"),
        };

        $checkout = PaymentCheckout::create([
            'subscription_id' => $subscription->id,
            'client_id' => $subscription->client_id,
            'purpose' => $purpose,
            'plan_id' => $plan?->id,
            'billing_period' => $billingPeriod,
            'amount' => $amount,
            'conversation_id' => 'chk-'.$subscription->id.'-'.Str::lower(Str::random(16)),
        ]);

        $result = $this->iyzico->initializeCheckoutForm($subscription, $checkout, route('subscription.callback'));

        if ($result->getStatus() === 'success' && $result->getToken()) {
            $checkout->update(['token' => $result->getToken()]);
        } else {
            $checkout->update(['status' => PaymentCheckout::FAILED, 'failure_reason' => $result->getErrorMessage()]);
        }

        return [$checkout, $result];
    }

    public function complete(string $token, string $via): CheckoutOutcome
    {
        $checkout = PaymentCheckout::where('token', $token)->first();

        if (! $checkout) {
            return new CheckoutOutcome(CheckoutOutcome::NOT_FOUND);
        }

        if ($checkout->status !== PaymentCheckout::PENDING) {
            return new CheckoutOutcome(CheckoutOutcome::ALREADY_PROCESSED, $checkout);
        }

        $result = $this->iyzico->retrieveCheckoutForm($token);

        if (! self::succeeded($result)) {
            return $this->fail($checkout, $result, $via);
        }

        try {
            $processed = DB::transaction(function () use ($checkout, $result, $via) {
                $locked = PaymentCheckout::whereKey($checkout->id)->lockForUpdate()->first();

                if (! $locked || $locked->status !== PaymentCheckout::PENDING) {
                    return false;
                }

                $this->apply($locked, $result);

                $locked->update([
                    'status' => PaymentCheckout::SUCCEEDED,
                    'completed_via' => $via,
                    'completed_at' => now(),
                ]);

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            return new CheckoutOutcome(CheckoutOutcome::ALREADY_PROCESSED, $checkout->fresh());
        } catch (Throwable $e) {
            // iyzico parayı çekti ama kayıt transaction'ı geri alındı: ödeme
            // kaydı ve abonelik yok. Elle eşleştirme için tek iz bu log.
            Log::critical('iyzico ödemesi başarılı ama kayıt transaction\'ı geri alındı; elle eşleştirme gerekiyor.', [
                'iyzico_payment_id' => $result->getPaymentId(),
                'conversation_id' => $checkout->conversation_id,
                'token' => $token,
                'subscription_id' => $checkout->subscription_id,
                'purpose' => $checkout->purpose,
                'amount' => (string) $checkout->amount,
                'via' => $via,
                'exception' => $e->getMessage(),
            ]);

            return new CheckoutOutcome(CheckoutOutcome::ERROR, $checkout);
        }

        if (! $processed) {
            return new CheckoutOutcome(CheckoutOutcome::ALREADY_PROCESSED, $checkout->fresh());
        }

        if ($checkout->purpose === PaymentCheckout::CARD_UPDATE) {
            $this->refundVerification($checkout, (string) $result->getPaymentId());
        }

        return new CheckoutOutcome(CheckoutOutcome::SUCCEEDED, $checkout->fresh());
    }

    /** iyzico'da API çağrısı başarılı VE ödeme tamamlanmış (3DS dahil). */
    public static function succeeded(CheckoutForm $result): bool
    {
        return $result->getStatus() === 'success' && $result->getPaymentStatus() === 'SUCCESS';
    }

    private function apply(PaymentCheckout $checkout, CheckoutForm $result): void
    {
        $subscription = Subscription::whereKey($checkout->subscription_id)->lockForUpdate()->firstOrFail();
        $amount = (float) $checkout->amount;
        $card = [
            'card_token' => $result->getCardToken(),
            'card_user_key' => $result->getCardUserKey(),
            'card_brand' => $result->getCardAssociation(),
            'card_last4' => $result->getLastFourDigits(),
        ];

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'client_id' => $subscription->client_id,
            'amount' => $amount,
            'status' => 'succeeded',
            'type' => match ($checkout->purpose) {
                PaymentCheckout::RECOVERY => SubscriptionPayment::RENEWAL,
                PaymentCheckout::CARD_UPDATE => SubscriptionPayment::CARD_VERIFICATION,
                default => SubscriptionPayment::INITIAL,
            },
            'iyzico_payment_id' => $result->getPaymentId(),
            'conversation_id' => $checkout->conversation_id,
            'paid_at' => now(),
        ]);

        match ($checkout->purpose) {
            PaymentCheckout::SUBSCRIBE => $this->lifecycle->activate(
                $subscription,
                $checkout->plan ?? throw new \RuntimeException('Checkout planı silinmiş.'),
                (string) $checkout->billing_period,
                $amount,
                $card,
            ),
            PaymentCheckout::RECOVERY => $subscription->status === Subscription::PAST_DUE
                ? $this->lifecycle->renew($subscription, $this->pricing->renewal($subscription, now()), $card)
                : $this->lifecycle->updateCard($subscription, $card),
            PaymentCheckout::CARD_UPDATE => $this->lifecycle->updateCard($subscription, $card),
            default => throw new \RuntimeException("Bilinmeyen checkout amacı: {$checkout->purpose}"),
        };
    }

    private function fail(PaymentCheckout $checkout, CheckoutForm $result, string $via): CheckoutOutcome
    {
        $reason = $result->getErrorMessage() ?? 'Ödeme tamamlanmadı ('.($result->getPaymentStatus() ?? $result->getStatus()).')';

        $processed = DB::transaction(function () use ($checkout, $reason, $via) {
            $locked = PaymentCheckout::whereKey($checkout->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== PaymentCheckout::PENDING) {
                return false;
            }

            $locked->update([
                'status' => PaymentCheckout::FAILED,
                'failure_reason' => mb_substr($reason, 0, 255),
                'completed_via' => $via,
                'completed_at' => now(),
            ]);

            SubscriptionPayment::create([
                'subscription_id' => $locked->subscription_id,
                'client_id' => $locked->client_id,
                'amount' => $locked->amount,
                'status' => 'failed',
                'type' => $locked->purpose === PaymentCheckout::CARD_UPDATE ? SubscriptionPayment::CARD_VERIFICATION : SubscriptionPayment::INITIAL,
                'conversation_id' => $locked->conversation_id,
                'failure_reason' => mb_substr($reason, 0, 255),
            ]);

            return true;
        });

        return new CheckoutOutcome($processed ? CheckoutOutcome::FAILED : CheckoutOutcome::ALREADY_PROCESSED, $checkout->fresh(), $reason);
    }

    private function refundVerification(PaymentCheckout $checkout, string $paymentId): void
    {
        try {
            $cancel = $this->iyzico->cancelPayment($paymentId, $checkout->conversation_id.'-cancel');
            $error = $cancel->getStatus() === 'success' ? null : ($cancel->getErrorMessage() ?? 'Bilinmeyen hata');
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        if ($error === null) {
            SubscriptionPayment::where('conversation_id', $checkout->conversation_id)->update(['status' => 'refunded']);

            return;
        }

        Log::error('Kart doğrulama tahsilatı iptal edilemedi; elle iade gerekiyor.', [
            'iyzico_payment_id' => $paymentId,
            'conversation_id' => $checkout->conversation_id,
            'error' => $error,
        ]);
    }
}
