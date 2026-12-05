<?php

namespace App\Services\Iyzico;

use App\Models\PaymentCheckout;
use App\Models\Plan;
use App\Models\Subscription;
use Iyzipay\Model\Cancel;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Iyzipay\Model\Payment;

/**
 * iyzico erişiminin uygulama içindeki tek kapısı. Gerçek uygulaması
 * IyzicoClient; testlerde Tests\Fakes\FakeIyzicoGateway kullanılır.
 * Sonuçları yorumlamak (status kontrolü) çağıranın işidir.
 */
interface IyzicoGateway
{
    /**
     * Hosted Checkout Form'u (3DS dahil) başlatır. Tutar, plan, dönem ve
     * conversationId `$checkout` kaydından gelir.
     */
    public function initializeCheckoutForm(Subscription $subscription, PaymentCheckout $checkout, string $callbackUrl): CheckoutFormInitialize;

    public function retrieveCheckoutForm(string $token): CheckoutForm;

    /** Saklı kartla 3DS'siz tahsilat (yenileme, upgrade farkı). */
    public function chargeStoredCard(Subscription $subscription, float $amount, string $conversationId, ?Plan $plan = null, ?string $billingPeriod = null): Payment;

    /** Aynı gün içindeki bir ödemeyi iptal eder (kart doğrulama tahsilatı). */
    public function cancelPayment(string $paymentId, string $conversationId): Cancel;
}
