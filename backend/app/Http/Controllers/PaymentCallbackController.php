<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Iyzico\IyzicoClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * iyzico'nun Checkout Form'dan (3D Secure dahil) döndüğü, oturumsuz
 * gelebilen callback — bkz. bootstrap/app.php CSRF istisnası. Doğru
 * aboneliği VE bu işlemde ödenmesi gereken plan/dönemi bulmak için
 * ekstra bir DB kolonu yerine `conversationId`'ye gömülü veriler
 * kullanılır (bkz. IyzicoClient::conversationIdFor) — abonelik satırının
 * o anki (değişmiş olabilecek) durumuna asla güvenilmez.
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
        $conversationId = $result->getConversationId();
        $parsed = $this->parseConversationId($conversationId);

        if (! $parsed) {
            return redirect()->route('panel.subscription.show')->with('error', 'Abonelik bulunamadı.');
        }

        [$subscriptionId, $planId, $billingPeriod] = $parsed;
        $subscription = Subscription::find($subscriptionId);
        $plan = Plan::find($planId);

        if (! $subscription || ! $plan) {
            return redirect()->route('panel.subscription.show')->with('error', 'Abonelik bulunamadı.');
        }

        // Replay koruması: bu tam checkout denemesi (conversationId) için
        // daha önce bir ödeme kaydı işlendiyse, aynı callback URL'i tekrar
        // ziyaret etmek (ör. tarayıcı geçmişinden) dönemi bir daha ücretsiz
        // uzatmasın veya tekrar aktive etmesin.
        if (SubscriptionPayment::where('conversation_id', $conversationId)->exists()) {
            return redirect()->route('panel.subscription.show')->with('status', 'Bu ödeme zaten işlendi.');
        }

        $amount = $plan->priceFor($billingPeriod);

        if ($result->getStatus() !== 'success') {
            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'client_id' => $subscription->client_id,
                'amount' => $amount,
                'status' => 'failed',
                'conversation_id' => $conversationId,
                'failure_reason' => $result->getErrorMessage(),
            ]);

            return redirect()->route('panel.subscription.checkout')
                ->with('error', 'Ödeme başarısız oldu: '.($result->getErrorMessage() ?? 'Bilinmeyen hata'));
        }

        $months = $billingPeriod === 'yearly' ? 12 : 1;

        $subscription->update([
            'plan_id' => $plan->id,
            'billing_period' => $billingPeriod,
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
            'conversation_id' => $conversationId,
            'paid_at' => now(),
        ]);

        return redirect()->route('panel.subscription.show')->with('status', 'Ödemeniz alındı, aboneliğiniz aktif.');
    }

    /**
     * `sub-{subscriptionId}-{planId}-{billingPeriod}-{random}` formatını
     * çözer. `subscriptionId`/`planId` sayısal olmalı, `billingPeriod`
     * yalnızca bilinen iki değerden biri olabilir — format uymazsa null
     * döner (abonelik bulunamadı olarak ele alınır).
     *
     * @return array{0: int, 1: int, 2: string}|null
     */
    protected function parseConversationId(?string $conversationId): ?array
    {
        if (! $conversationId || ! preg_match('/^sub-(\d+)-(\d+)-(monthly|yearly)-/', $conversationId, $m)) {
            return null;
        }

        return [(int) $m[1], (int) $m[2], $m[3]];
    }
}
