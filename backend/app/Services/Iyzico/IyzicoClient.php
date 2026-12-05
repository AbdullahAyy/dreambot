<?php

namespace App\Services\Iyzico;

use App\Models\Client;
use App\Models\PaymentCheckout;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Str;
use Iyzipay\Model\Address;
use Iyzipay\Model\BasketItem;
use Iyzipay\Model\BasketItemType;
use Iyzipay\Model\Buyer;
use Iyzipay\Model\Cancel;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Iyzipay\Model\Currency;
use Iyzipay\Model\Locale;
use Iyzipay\Model\Payment;
use Iyzipay\Model\PaymentCard;
use Iyzipay\Model\PaymentChannel;
use Iyzipay\Model\PaymentGroup;
use Iyzipay\Options;
use Iyzipay\Request\CreateCancelRequest;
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
     * Hosted Checkout Form (3D Secure dahil tüm akışı iyzico'nun sayfası
     * yönetir). Plan, dönem, tutar ve conversationId PaymentCheckout
     * kaydından gelir: aboneliğin o anki (değişebilir) satırından değil.
     *
     * iyzico'nun retrieve yanıtındaki conversationId alanı bizim retrieve
     * isteğimizin değerini yansıtıyor, initialize'dakini değil (canlıda
     * görüldü). Bu yüzden token ↔ conversationId eşlemesi PaymentCheckout
     * tablosunda tutulur; webhook saatler sonra gelse de bulunur.
     */
    public function initializeCheckoutForm(Subscription $subscription, PaymentCheckout $checkout, string $callbackUrl): CheckoutFormInitialize
    {
        $amount = (float) $checkout->amount;
        $plan = $checkout->plan ?? $subscription->pricingPlan;
        $billingPeriod = $checkout->billing_period ?? (string) $subscription->billing_period;

        $request = new CreateCheckoutFormInitializeRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId($checkout->conversation_id);
        $request->setPrice($this->formatPrice($amount));
        $request->setPaidPrice($this->formatPrice($amount));
        $request->setCurrency(Currency::TL);
        $request->setBasketId('chk-'.$checkout->id);
        $request->setPaymentGroup(PaymentGroup::SUBSCRIPTION);
        $request->setCallbackUrl($callbackUrl);
        $request->setEnabledInstallments([1]);
        // Kart değiştirmede yeni kart aynı iyzico kart kullanıcısına eklenir.
        if (filled($subscription->card_user_key)) {
            $request->setCardUserKey($subscription->card_user_key);
        }
        $request->setBuyer($this->buyerFor($subscription));
        $request->setShippingAddress($this->addressFor($subscription->client));
        $request->setBillingAddress($this->addressFor($subscription->client));
        $request->setBasketItems([$this->basketItemFor($plan, $billingPeriod, $amount, $checkout->purpose)]);

        return CheckoutFormInitialize::create($request, $this->options());
    }

    /**
     * Callback/webhook'taki token ile sonucu çeker; başarılıysa
     * cardUserKey/cardToken burada gelir. Retrieve isteğinin kendi
     * conversationId'si yalnızca bu çağrının izi içindir.
     */
    public function retrieveCheckoutForm(string $token): CheckoutForm
    {
        $request = new RetrieveCheckoutFormRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId((string) Str::uuid());
        $request->setToken($token);

        return CheckoutForm::retrieve($request, $this->options());
    }

    public function cancelPayment(string $paymentId, string $conversationId): Cancel
    {
        $request = new CreateCancelRequest;
        $request->setLocale(Locale::TR);
        $request->setConversationId($conversationId);
        $request->setPaymentId($paymentId);
        $request->setIp(request()->ip() ?? '127.0.0.1');
        $request->setReason('other');
        $request->setDescription('Kart doğrulama tahsilatı');

        return Cancel::create($request, $this->options());
    }

    /**
     * Yenileme tahsilatı: saklı `cardUserKey`/`cardToken` ile CVV/3DS
     * olmadan tekrar tahsilat — iyzico'nun resmi tekrar-tahsilat yöntemi.
     */
    public function chargeStoredCard(Subscription $subscription, float $amount, string $conversationId, ?Plan $plan = null, ?string $billingPeriod = null): Payment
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
        $request->setBasketId(mb_substr($conversationId, 0, 60));
        $request->setPaymentChannel(PaymentChannel::WEB);
        $request->setPaymentGroup(PaymentGroup::SUBSCRIPTION);
        $request->setPaymentCard($paymentCard);
        $request->setBuyer($this->buyerFor($subscription));
        $request->setShippingAddress($this->addressFor($subscription->client));
        $request->setBillingAddress($this->addressFor($subscription->client));
        $request->setBasketItems([$this->basketItemFor(
            $plan ?? $subscription->pricingPlan,
            $billingPeriod ?? (string) $subscription->billing_period,
            $amount,
        )]);

        return Payment::create($request, $this->options());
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

    protected function basketItemFor(?Plan $plan, string $billingPeriod, float $amount, ?string $purpose = null): BasketItem
    {
        $periodLabel = Subscription::BILLING_PERIOD_LABELS[$billingPeriod] ?? $billingPeriod;

        $item = new BasketItem;
        $item->setId($plan ? 'plan-'.$plan->id : 'subscription');
        $item->setName($purpose === PaymentCheckout::CARD_UPDATE
            ? config('product.name').' kart doğrulama (iade edilir)'
            : config('product.name')." Abonelik — {$plan?->name} ({$periodLabel})");
        $item->setCategory1('SaaS');
        $item->setItemType(BasketItemType::VIRTUAL);
        $item->setPrice($this->formatPrice($amount));

        return $item;
    }
}
