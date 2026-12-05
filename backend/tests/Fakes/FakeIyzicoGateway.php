<?php

namespace Tests\Fakes;

use App\Models\PaymentCheckout;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Iyzico\IyzicoGateway;
use Illuminate\Contracts\Foundation\Application;
use Iyzipay\Model\Cancel;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Iyzipay\Model\Payment;
use PHPUnit\Framework\Assert;

/**
 * Testlerde iyzico'nun yerine geçer: ağ çağrısı yok, sonuçlar testten
 * ayarlanır ve yapılan çağrılar kaydedilir.
 *
 *   $iyzico = FakeIyzicoGateway::install($this->app);
 *   $iyzico->checkoutSucceeds('tok');
 *   $iyzico->chargeFails('Yetersiz bakiye');
 */
class FakeIyzicoGateway implements IyzicoGateway
{
    /** @var array<string, CheckoutForm> */
    private array $checkoutResults = [];

    /** @var list<Payment> sıradaki tahsilat sonuçları; boşsa başarılı */
    private array $chargeResults = [];

    public bool $cancelSucceeds = true;

    /** @var list<array{subscription_id: int, amount: float, conversation_id: string, plan_id: int|null, billing_period: string|null}> */
    public array $charges = [];

    /** @var list<array{subscription_id: int, checkout_id: int, purpose: string, amount: float, token: string}> */
    public array $checkouts = [];

    /** @var list<array{payment_id: string, conversation_id: string}> */
    public array $cancels = [];

    /** @var list<string> */
    public array $retrieved = [];

    public static function install(Application $app): self
    {
        $fake = new self;
        $app->instance(IyzicoGateway::class, $fake);

        return $fake;
    }

    public function checkoutSucceeds(string $token, string $paymentId = 'pay-1', string $last4 = '4242'): self
    {
        $result = new CheckoutForm;
        $result->setStatus('success');
        $result->setPaymentStatus('SUCCESS');
        $result->setPaymentId($paymentId);
        $result->setCardToken('card-token-'.$last4);
        $result->setCardUserKey('card-user-key');
        $result->setCardAssociation('MASTER_CARD');
        $result->setLastFourDigits($last4);

        $this->checkoutResults[$token] = $result;

        return $this;
    }

    /** API çağrısı başarılı ama ödeme tamamlanmadı (ör. 3DS reddi). */
    public function checkoutFails(string $token, string $message = 'Kart reddedildi'): self
    {
        $result = new CheckoutForm;
        $result->setStatus('success');
        $result->setPaymentStatus('FAILURE');
        $result->setErrorMessage($message);

        $this->checkoutResults[$token] = $result;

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

    public function initializeCheckoutForm(Subscription $subscription, PaymentCheckout $checkout, string $callbackUrl): CheckoutFormInitialize
    {
        $token = 'fake-token-'.(count($this->checkouts) + 1);
        $this->checkouts[] = [
            'subscription_id' => $subscription->id,
            'checkout_id' => $checkout->id,
            'purpose' => $checkout->purpose,
            'amount' => (float) $checkout->amount,
            'token' => $token,
        ];

        $result = new CheckoutFormInitialize;
        $result->setStatus('success');
        $result->setToken($token);
        $result->setPaymentPageUrl('https://sandbox-cpp.iyzipay.com/?token='.$token);

        return $result;
    }

    public function retrieveCheckoutForm(string $token): CheckoutForm
    {
        Assert::assertArrayHasKey($token, $this->checkoutResults, "Fake iyzico: '{$token}' için checkout sonucu ayarlanmadı.");
        $this->retrieved[] = $token;

        return $this->checkoutResults[$token];
    }

    public function chargeStoredCard(Subscription $subscription, float $amount, string $conversationId, ?Plan $plan = null, ?string $billingPeriod = null): Payment
    {
        $this->charges[] = [
            'subscription_id' => $subscription->id,
            'amount' => $amount,
            'conversation_id' => $conversationId,
            'plan_id' => $plan?->id,
            'billing_period' => $billingPeriod,
        ];

        if ($this->chargeResults === []) {
            $this->chargeSucceeds('pay-'.count($this->charges));
        }

        return array_shift($this->chargeResults);
    }

    public function cancelPayment(string $paymentId, string $conversationId): Cancel
    {
        $this->cancels[] = ['payment_id' => $paymentId, 'conversation_id' => $conversationId];

        $cancel = new Cancel;
        $cancel->setStatus($this->cancelSucceeds ? 'success' : 'failure');
        if (! $this->cancelSucceeds) {
            $cancel->setErrorMessage('İptal edilemedi');
        }

        return $cancel;
    }
}
