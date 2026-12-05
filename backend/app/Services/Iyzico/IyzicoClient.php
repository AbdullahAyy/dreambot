<?php

namespace App\Services\Iyzico;

use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Facades\Cache;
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
class IyzicoClient implements IyzicoGateway
{
    protected function options(): Options
    {
        $options = new Options;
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
        $conversationId = $this->conversationIdFor($subscription, $plan, $billingPeriod);

        $request = new CreateCheckoutFormInitializeRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId($conversationId);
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

        $result = CheckoutFormInitialize::create($request, $this->options());

        // iyzico'nun retrieve (checkoutform/auth/ecom/detail) uç noktası,
        // yanıttaki conversationId alanına BİZİM retrieve isteğine
        // koyduğumuz değeri yansıtır — initialize sırasında gömdüğümüz
        // orijinal conversationId'yi DEĞİL (canlıda görüldü: retrieve
        // sonucu rastgele bir UUID döndü, "sub-..." formatı hiç
        // çıkmadı). Bu yüzden token→conversationId eşlemesini burada,
        // ikisini de bildiğimiz anda, kendimiz saklıyoruz.
        if ($result->getToken()) {
            Cache::put(self::checkoutCacheKey($result->getToken()), $conversationId, now()->addHours(2));
        }

        return $result;
    }

    /**
     * Callback'te iyzico'nun döndürdüğü `token` ile sonucu çeker —
     * başarılıysa `getCardUserKey()`/`getCardToken()` burada gelir.
     * Retrieve isteğinin KENDİ conversationId'si yalnızca bu API
     * çağrısını iyzico tarafında iz sürmek için var; orijinal checkout'un
     * conversationId'siyle bir ilgisi yok (bkz. initializeCheckoutForm).
     */
    public function retrieveCheckoutForm(string $token): CheckoutForm
    {
        $request = new RetrieveCheckoutFormRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId((string) Str::uuid());
        $request->setToken($token);

        return CheckoutForm::retrieve($request, $this->options());
    }

    /**
     * `initializeCheckoutForm`'da saklanan orijinal conversationId'yi
     * `token` ile geri getirir. Bilerek `pull` değil `get` kullanılır —
     * iyzico veya tarayıcı aynı callback'i tekrar tetiklerse (ör. çift
     * POST), ikinci istek de conversationId'yi bulabilmeli ki
     * PaymentCallbackController'daki `subscription_payments` replay
     * koruması normal şekilde çalışsın; `pull` ile ilk istek cache'i
     * silseydi ikinci istek "abonelik bulunamadı" hatasına düşerdi.
     * TTL (2 saat) doğal olarak temizler.
     */
    public function originalConversationIdFor(string $token): ?string
    {
        return Cache::get(self::checkoutCacheKey($token));
    }

    protected static function checkoutCacheKey(string $token): string
    {
        return 'iyzico:checkout-conversation:'.$token;
    }

    /**
     * Yenileme tahsilatı: saklı `cardUserKey`/`cardToken` ile CVV/3DS
     * olmadan tekrar tahsilat — iyzico'nun resmi tekrar-tahsilat yöntemi.
     */
    public function chargeStoredCard(Subscription $subscription, float $amount, string $conversationId): Payment
    {
        $paymentCard = new PaymentCard;
        $paymentCard->setCardUserKey($subscription->card_user_key);
        $paymentCard->setCardToken($subscription->card_token);

        $request = new CreatePaymentRequest;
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

    /**
     * Alıcı bilgileri client'ın onboarding'de girdiği gerçek fatura
     * profilinden gelir (yol-haritasi.md B2). Bireysel hesapta ad/soyad
     * resmi addan, kurumsal hesapta hesap sahibinin adından alınır;
     * kimlik no alanına TCKN (bireysel) veya VKN (kurumsal) gönderilir.
     * Telefon profilde yoksa (eski kayıtlar) alan hiç gönderilmez —
     * iyzico'da gsmNumber zorunlu değil.
     */
    public function buyerFor(Subscription $subscription): Buyer
    {
        $client = $subscription->client;
        $user = $client->users()->oldest('id')->first();

        $personName = $client->billing_type === 'individual'
            ? ($client->legal_name ?: $user?->name)
            : ($user?->name ?: $client->legal_name);
        [$name, $surname] = self::splitName($personName ?: $client->company_name);

        $buyer = new Buyer;
        $buyer->setId((string) $client->id);
        $buyer->setName($name);
        $buyer->setSurname($surname);
        $buyer->setEmail($user?->email ?? config('product.billing_email'));
        if (filled($client->billing_phone)) {
            $buyer->setGsmNumber($client->billing_phone);
        }
        $buyer->setIdentityNumber((string) $client->tax_number);
        $buyer->setRegistrationAddress(self::fullAddress($client));
        $buyer->setCity((string) $client->billing_city);
        $buyer->setCountry('Turkey');
        $buyer->setZipCode((string) $client->billing_postal_code);
        $buyer->setIp(request()?->ip() ?? '127.0.0.1');

        return $buyer;
    }

    public function addressFor(Client $client): Address
    {
        $address = new Address;
        $address->setContactName($client->legal_name ?: $client->company_name);
        $address->setCity((string) $client->billing_city);
        $address->setCountry('Turkey');
        $address->setAddress(self::fullAddress($client));
        $address->setZipCode((string) $client->billing_postal_code);

        return $address;
    }

    /**
     * "Ayşe Nur Yılmaz" → ["Ayşe Nur", "Yılmaz"]. Tek kelimelik adlarda
     * soyad da aynı kelime olur (iyzico ikisini de zorunlu tutuyor).
     *
     * @return array{0: string, 1: string}
     */
    protected static function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [$fullName];

        if (count($parts) === 1) {
            return [$parts[0], $parts[0]];
        }

        $surname = array_pop($parts);

        return [implode(' ', $parts), $surname];
    }

    protected static function fullAddress(Client $client): string
    {
        return trim(implode(' ', array_filter([
            $client->billing_address,
            $client->billing_district && $client->billing_city
                ? $client->billing_district.'/'.$client->billing_city
                : ($client->billing_district ?: $client->billing_city),
        ])));
    }

    protected function basketItemFor(Plan $plan, string $billingPeriod, float $amount): BasketItem
    {
        $periodLabel = Subscription::BILLING_PERIOD_LABELS[$billingPeriod] ?? $billingPeriod;

        $item = new BasketItem;
        $item->setId('plan-'.$plan->id);
        $item->setName(config('product.name')." Abonelik — {$plan->name} ({$periodLabel})");
        $item->setCategory1('SaaS');
        $item->setItemType(BasketItemType::VIRTUAL);
        $item->setPrice($this->formatPrice($amount));

        return $item;
    }
}
