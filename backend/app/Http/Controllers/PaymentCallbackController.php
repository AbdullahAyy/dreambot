<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Iyzico\IyzicoClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * iyzico'nun Checkout Form'dan (3D Secure dahil) döndüğü, oturumsuz
 * gelebilen callback — bkz. bootstrap/app.php CSRF istisnası. Doğru
 * aboneliği bulmak için ekstra bir DB kolonu yerine `conversationId`'ye
 * gömülü abonelik id'si kullanılır (bkz. IyzicoClient::conversationIdFor).
 */
class PaymentCallbackController extends Controller
{
    public function iyzicoCheckout(Request $request, IyzicoClient $iyzico): RedirectResponse
    {
        $token = $request->input('token');

        if (! $token) {
            return redirect()->route('panel.subscription.checkout')->with('error', 'Ödeme sonucu alınamadı.');
        }

        $result = $iyzico->retrieveCheckoutForm($token);
        $subscription = $this->resolveSubscription($result->getConversationId());

        if (! $subscription) {
            return redirect()->route('panel.subscription.show')->with('error', 'Abonelik bulunamadı.');
        }

        $amount = $subscription->pricingPlan->priceFor($subscription->billing_period);

        if ($result->getStatus() !== 'success') {
            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'client_id' => $subscription->client_id,
                'amount' => $amount,
                'status' => 'failed',
                'conversation_id' => $result->getConversationId(),
                'failure_reason' => $result->getErrorMessage(),
            ]);

            return redirect()->route('panel.subscription.checkout')
                ->with('error', 'Ödeme başarısız oldu: '.($result->getErrorMessage() ?? 'Bilinmeyen hata'));
        }

        $months = $subscription->renewalIntervalMonths();

        $subscription->update([
            'status' => 'active',
            'payment_provider' => 'iyzico',
            'card_token' => $result->getCardToken(),
            'card_user_key' => $result->getCardUserKey(),
            'card_brand' => $result->getCardAssociation(),
            'card_last4' => $result->getLastFourDigits(),
            'price' => $amount,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonthsNoOverflow($months),
            'cancel_at_period_end' => false,
        ]);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'client_id' => $subscription->client_id,
            'amount' => $amount,
            'status' => 'succeeded',
            'iyzico_payment_id' => $result->getPaymentId(),
            'conversation_id' => $result->getConversationId(),
            'paid_at' => now(),
        ]);

        return redirect()->route('panel.subscription.show')->with('status', 'Ödemeniz alındı, aboneliğiniz aktif.');
    }

    protected function resolveSubscription(?string $conversationId): ?Subscription
    {
        if (! $conversationId || ! str_starts_with($conversationId, 'sub-')) {
            return null;
        }

        $id = (int) explode('-', $conversationId)[1];

        return Subscription::find($id);
    }
}
