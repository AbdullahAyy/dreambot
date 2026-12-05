<?php

namespace Tests\Fakes;

use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Iyzico\IyzicoGateway;
use Illuminate\Contracts\Foundation\Application;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Iyzipay\Model\Payment;
use PHPUnit\Framework\Assert;

/**
 * Testlerde iyzico'nun yerine geçer: ağ çağrısı yok, sonuçlar testten
 * ayarlanır ve yapılan çağrılar kaydedilir.
 *
 *   $iyzico = FakeIyzicoGateway::install($this->app);
 *   $iyzico->checkoutSucceeds('tok', $conversationId);
 *   $iyzico->chargeFails('Yetersiz bakiye');
 */
class FakeIyzicoGateway implements IyzicoGateway
{
    /** @var array<string, CheckoutForm> */
    private array $checkoutResults = [];

    /** @var array<string, string> token => conversationId */
    private array $conversationIds = [];

    /** @var list<Payment> sıradaki tahsilat sonuçları; boşsa başarılı */
    private array $chargeResults = [];

    /** @var list<array{subscription_id: int, amount: float, conversation_id: string}> */
    public array $charges = [];

    /** @var list<array{subscription_id: int, plan_id: int, billing_period: string, conversation_id: string}> */
    public array $checkouts = [];

    public static function install(Application $app): self
    {
        $fake = new self;
        $app->instance(IyzicoGateway::class, $fake);

        return $fake;
    }

    public function checkoutSucceeds(string $token, string $conversationId, string $paymentId = 'pay-1'): self
    {
        $result = new CheckoutForm;
        $result->setStatus('success');
        $result->setPaymentStatus('SUCCESS');
        $result->setPaymentId($paymentId);
        $result->setCardToken('card-token');
        $result->setCardUserKey('card-user-key');
        $result->setCardAssociation('MASTER_CARD');
        $result->setLastFourDigits('4242');

        $this->checkoutResults[$token] = $result;
        $this->conversationIds[$token] = $conversationId;

        return $this;
    }

    public function checkoutFails(string $token, string $conversationId, string $message = 'Kart reddedildi'): self
    {
        $result = new CheckoutForm;
        $result->setStatus('failure');
        $result->setErrorMessage($message);

        $this->checkoutResults[$token] = $result;
        $this->conversationIds[$token] = $conversationId;

        return $this;
    }

    public function chargeSucceeds(string $paymentId = 'renew-pay'): self
    {
        $payment = new Payment;
        $payment->setStatus('success');
        $payment->setPaymentId($paymentId);
        $this->chargeResults[] = $payment;

        return $this;
    }

    public function chargeFails(string $message = 'Kart reddedildi'): self
    {
        $payment = new Payment;
        $payment->setStatus('failure');
        $payment->setErrorMessage($message);
        $this->chargeResults[] = $payment;

        return $this;
    }

    public function initializeCheckoutForm(Subscription $subscription, Plan $plan, string $billingPeriod, string $callbackUrl): CheckoutFormInitialize
    {
        $conversationId = "sub-{$subscription->id}-{$plan->id}-{$billingPeriod}-fake".count($this->checkouts);
        $this->checkouts[] = [
            'subscription_id' => $subscription->id,
            'plan_id' => $plan->id,
            'billing_period' => $billingPeriod,
            'conversation_id' => $conversationId,
        ];

        $token = 'fake-token-'.count($this->checkouts);
        $this->conversationIds[$token] = $conversationId;

        $result = new CheckoutFormInitialize;
        $result->setStatus('success');
        $result->setToken($token);
        $result->setPaymentPageUrl('https://sandbox-cpp.iyzipay.com/?token='.$token);

        return $result;
    }

    public function retrieveCheckoutForm(string $token): CheckoutForm
    {
        Assert::assertArrayHasKey($token, $this->checkoutResults, "Fake iyzico: '{$token}' için checkout sonucu ayarlanmadı.");

        return $this->checkoutResults[$token];
    }

    public function originalConversationIdFor(string $token): ?string
    {
        return $this->conversationIds[$token] ?? null;
    }

    public function chargeStoredCard(Subscription $subscription, float $amount, string $conversationId): Payment
    {
        $this->charges[] = [
            'subscription_id' => $subscription->id,
            'amount' => $amount,
            'conversation_id' => $conversationId,
        ];

        return array_shift($this->chargeResults) ?? (new self)->chargeSucceeds()->chargeResults[0];
    }
}
