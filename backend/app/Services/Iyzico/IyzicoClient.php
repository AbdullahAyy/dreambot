<?php

namespace App\Services\Iyzico;

use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Str;
use Iyzipay\Model\Address;
use Iyzipay\Model\BasketItem;
use Iyzipay\Model\BasketItemType;
use Iyzipay\Model\Buyer;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Iyzipay\Model\Currency;
use Iyzipay\Model\Locale;
use Iyzipay\Model\Payment;
use Iyzipay\Model\PaymentCard;
use Iyzipay\Model\PaymentChannel;
use Iyzipay\Model\PaymentGroup;
use Iyzipay\Options;
use Iyzipay\Request\CreateCheckoutFormInitializeRequest;
use Iyzipay\Request\CreatePaymentRequest;
use Iyzipay\Request\RetrieveCheckoutFormRequest;

/**
 * iyzico'nun `iyzipay-php` SDK'sının ince sarmalayıcısı — imza/HMAC işini
 * SDK zaten hallediyor, burada elle yapılmıyor. Bu sınıf iş mantığı
 * içermez: ilk ödeme+kart kaydı (Checkout Form) ve saklı kartla tekrar
 * tahsilat (Payment) için istek/yanıt nesnelerini kurup döndürür — sonucu
 * yorumlamak (status kontrolü) çağıran tarafın işidir.
 */
class IyzicoClient
{
    protected function options(): Options
    {
        $options = new Options();
        $options->setApiKey(config('iyzico.api_key'));
        $options->setSecretKey(config('iyzico.secret_key'));
        $options->setBaseUrl(config('iyzico.base_url'));

        return $options;
    }

    /**
     * İlk ödeme + kart kaydı: iyzico'nun hosted Checkout Form'unu başlatır.
     * Dönen `paymentPageUrl`'e kullanıcı yönlendirilir, 3D Secure dahil tüm
     * akışı iyzico'nun sayfası yönetir.
     *
     * Plan/dönem/tutar bilerek `$subscription`'ın MEVCUT (değişebilir)
     * durumundan değil, doğrudan parametre olarak gelen `$plan`/
     * `$billingPeriod`'dan hesaplanıyor ve conversationId'ye gömülüyor —
     * kullanıcı checkout tamamlanmadan ikinci bir plan seçip aynı satırı
     * güncellerse (ör. ucuz planı ödeyip callback'ten önce pahalı plana
     * geçerse), callback yine de BU işlemin ödediği plan/tutarı uygular,
     * satırın o anki durumunu değil (bkz. PaymentCallbackController).
     */
    public function initializeCheckoutForm(Subscription $subscription, Plan $plan, string $billingPeriod, string $callbackUrl): CheckoutFormInitialize
    {
        $amount = $plan->priceFor($billingPeriod);

        $request = new CreateCheckoutFormInitializeRequest();
        $request->setLocale(Locale::TR);
        $request->setConversationId($this->conversationIdFor($subscription, $plan, $billingPeriod));
        $request->setPrice($this->formatPrice($amount));
        $request->setPaidPrice($this->formatPrice($amount));
        $request->setCurrency(Currency::TL);
        $request->setBasketId('sub-'.$subscription->id);
        $request->setPaymentGroup(PaymentGroup::SUBSCRIPTION);
        $request->setCallbackUrl($callbackUrl);
        $request->setEnabledInstallments([1]);
        $request->setBuyer($this->buyerFor($subscription));
        $request->setShippingAddress($this->addressFor($subscription->client));
        $request->setBillingAddress($this->addressFor($subscription->client));
        $request->setBasketItems([$this->basketItemFor($plan, $billingPeriod, $amount)]);

        return CheckoutFormInitialize::create($request, $this->options());
    }

    /**
     * Callback'te iyzico'nun döndürdüğü `token` ile sonucu çeker —
     * başarılıysa `getCardUserKey()`/`getCardToken()` burada gelir.
     */
    public function retrieveCheckoutForm(string $token): CheckoutForm
    {
        $request = new RetrieveCheckoutFormRequest();
        $request->setLocale(Locale::TR);
        $request->setConversationId((string) Str::uuid());
        $request->setToken($token);

        return CheckoutForm::retrieve($request, $this->options());
    }

    /**
     * Yenileme tahsilatı: saklı `cardUserKey`/`cardToken` ile CVV/3DS
     * olmadan tekrar tahsilat — iyzico'nun resmi tekrar-tahsilat yöntemi.
     */
    public function chargeStoredCard(Subscription $subscription, float $amount, string $conversationId): Payment
    {
        $paymentCard = new PaymentCard();
        $paymentCard->setCardUserKey($subscription->card_user_key);
        $paymentCard->setCardToken($subscription->card_token);

        $request = new CreatePaymentRequest();
        $request->setLocale(Locale::TR);
        $request->setConversationId($conversationId);
        $request->setPrice($this->formatPrice($amount));
        $request->setPaidPrice($this->formatPrice($amount));
        $request->setCurrency(Currency::TL);
        $request->setInstallment(1);
        $request->setBasketId('renew-'.$subscription->id.'-'.now()->format('Ymd'));
        $request->setPaymentChannel(PaymentChannel::WEB);
        $request->setPaymentGroup(PaymentGroup::SUBSCRIPTION);
        $request->setPaymentCard($paymentCard);
        $request->setBuyer($this->buyerFor($subscription));
        $request->setShippingAddress($this->addressFor($subscription->client));
        $request->setBillingAddress($this->addressFor($subscription->client));
        $request->setBasketItems([$this->basketItemFor($subscription->pricingPlan, $subscription->billing_period, $amount)]);

        return Payment::create($request, $this->options());
    }

    /**
     * Checkout başlatma sırasında conversationId'ye abonelik id'si +
     * seçilen plan/dönem gömülür — callback'te ekstra bir DB kolonu
     * olmadan hem doğru aboneliği bulmak hem de o anki satır durumuna
     * değil, BU işlemde ödenmesi gereken plan/tutara güvenmek için
     * (bkz. PaymentCallbackController::resolveCheckout).
     */
    public function conversationIdFor(Subscription $subscription, Plan $plan, string $billingPeriod): string
    {
        return 'sub-'.$subscription->id.'-'.$plan->id.'-'.$billingPeriod.'-'.Str::random(12);
    }

    protected function formatPrice(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    protected function buyerFor(Subscription $subscription): Buyer
    {
        $client = $subscription->client;
        $user = $client->users()->first();

        $buyer = new Buyer();
        $buyer->setId((string) $client->id);
        $buyer->setName($user?->name ?? $client->company_name);
        $buyer->setSurname($client->company_name);
        $buyer->setEmail($user?->email ?? 'billing@dreambot.app');
        $buyer->setGsmNumber('+905000000000');
        $buyer->setIdentityNumber('11111111111');
        $buyer->setRegistrationAddress($client->company_name);
        $buyer->setCity('Istanbul');
        $buyer->setCountry('Turkey');
        $buyer->setZipCode('34000');
        $buyer->setIp(request()?->ip() ?? '127.0.0.1');

        return $buyer;
    }

    protected function addressFor(Client $client): Address
    {
        $address = new Address();
        $address->setContactName($client->company_name);
        $address->setCity('Istanbul');
        $address->setCountry('Turkey');
        $address->setAddress($client->company_name);
        $address->setZipCode('34000');

        return $address;
    }

    protected function basketItemFor(Plan $plan, string $billingPeriod, float $amount): BasketItem
    {
        $periodLabel = Subscription::BILLING_PERIOD_LABELS[$billingPeriod] ?? $billingPeriod;

        $item = new BasketItem();
        $item->setId('plan-'.$plan->id);
        $item->setName("Dreambot Abonelik — {$plan->name} ({$periodLabel})");
        $item->setCategory1('SaaS');
        $item->setItemType(BasketItemType::VIRTUAL);
        $item->setPrice($this->formatPrice($amount));

        return $item;
    }
}
