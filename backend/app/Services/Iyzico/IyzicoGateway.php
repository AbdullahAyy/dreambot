<?php

namespace App\Services\Iyzico;

use App\Models\Plan;
use App\Models\Subscription;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Iyzipay\Model\Payment;

/**
 * iyzico ile konuşan her şey bu arayüzün arkasında (Faz 3.5): uygulama
 * IyzicoClient'ı, testler Tests\Fakes\FakeIyzicoGateway'i kullanır.
 * Dönüş tipleri iyzipay-php SDK'sının yanıt nesneleri; sonucu yorumlamak
 * (status kontrolü) çağıran tarafın işi.
 */
interface IyzicoGateway
{
    /**
     * İlk ödeme + kart kaydı için hosted Checkout Form'u başlatır (3DS dahil
     * akışı iyzico yönetir). Plan, dönem ve tutar conversationId'ye gömülür.
     */
    public function initializeCheckoutForm(Subscription $subscription, Plan $plan, string $billingPeriod, string $callbackUrl): CheckoutFormInitialize;

    /** Callback/webhook'ta checkout sonucunu `token` ile çeker. */
    public function retrieveCheckoutForm(string $token): CheckoutForm;

    /** initializeCheckoutForm'da gömülen orijinal conversationId (yoksa null). */
    public function originalConversationIdFor(string $token): ?string;

    /** Saklı kartla (cardUserKey/cardToken) NON-3D tahsilat. */
    public function chargeStoredCard(Subscription $subscription, float $amount, string $conversationId): Payment;
}
