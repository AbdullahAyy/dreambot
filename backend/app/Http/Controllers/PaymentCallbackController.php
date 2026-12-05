<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Iyzico\IyzicoClient;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * iyzico'nun Checkout Form'dan (3D Secure dahil) döndüğü, oturumsuz
 * gelebilen callback — bkz. bootstrap/app.php CSRF istisnası. Doğru
 * aboneliği VE bu işlemde ödenmesi gereken plan/dönemi bulmak için
 * ekstra bir DB kolonu yerine `conversationId`'ye gömülü veriler
 * kullanılır (bkz. IyzicoClient::conversationIdFor) — abonelik satırının
 * o anki (değişmiş olabilecek) durumuna asla güvenilmez.
 *
 * Panelin checkout ekranı ödeme sayfasını artık kendi domain'inde bir
 * modal içinde iframe olarak açıyor (bkz. Panel\SubscriptionController,
 * panel/subscription/checkout.blade.php) — bu yüzden bu callback normal
 * bir redirect() yerine `payment.breakout` view'ını döner: küçük bir
 * script ile `window.top` üzerinden gerçek hedefe (panel sayfası) gider.
 * İki sebebi var: (1) UX — iframe küçük bir modal, panelin tamamını
 * içine sığdırmak yerine üst pencereyi yönlendirmek gerekiyor; (2) daha
 * önce top-level `redirect()->away($paymentPageUrl)` ile iyzico'ya tam
 * sayfa geçildiğinde, iyzico'nun bu URL'e geri POST'u tarayıcı için
 * "cross-site" sayılıyordu — SESSION_SAME_SITE=lax altında bu POST
 * oturum çerezini taşımıyordu, callback biter bitmez auth gerektiren
 * sayfaya redirect edilince kullanıcı login'e düşüyordu (görülen bug).
 * Artık üst pencere hiç iyzico'ya gitmediği için bu çerez sorunu da
 * ortadan kalkıyor.
 */
class PaymentCallbackController extends Controller
{
    public function iyzicoCheckout(Request $request, IyzicoClient $iyzico): View
    {
        $token = $request->input('token');

        // Prod'da LOG_LEVEL=warning olduğu için bilinçli olarak warning
        // kullanılıyor — bu düşük trafikli, kritik bir uç nokta; sessizce
        // atlanan bir callback'i (ör. eksik token) teşhis edebilmek log
        // seviyesini genel olarak düşürmekten daha değerli.
        Log::warning('iyzico callback alındı', [
            'has_token' => (bool) $token,
            'method' => $request->method(),
        ]);

        if (! $token) {
            return $this->breakout('panel.subscription.checkout', ['error' => 'Ödeme sonucu alınamadı.']);
        }

        $result = $iyzico->retrieveCheckoutForm($token);

        // $result->getConversationId() BURADA KULLANILMAZ: iyzico'nun
        // retrieve yanıtı bu alana bizim retrieve isteğimize koyduğumuz
        // (rastgele) conversationId'yi yansıtıyor, initialize sırasında
        // gömdüğümüz orijinali değil (bkz. IyzicoClient). Orijinali
        // initialize anında kendimiz sakladığımız cache'ten okuyoruz.
        $conversationId = $iyzico->originalConversationIdFor($token);
        $parsed = $this->parseConversationId($conversationId);

        Log::warning('iyzico checkout sonucu çözüldü', [
            'status' => $result->getStatus(),
            'conversation_id' => $conversationId,
            'parsed' => $parsed !== null,
        ]);

        if (! $parsed) {
            return $this->breakout('panel.subscription.show', ['error' => 'Abonelik bulunamadı.']);
        }

        [$subscriptionId, $planId, $billingPeriod] = $parsed;
        $subscription = Subscription::find($subscriptionId);
        $plan = Plan::find($planId);

        if (! $subscription || ! $plan) {
            return $this->breakout('panel.subscription.show', ['error' => 'Abonelik bulunamadı.']);
        }

        // Replay koruması: bu tam checkout denemesi (conversationId) için
        // daha önce bir ödeme kaydı işlendiyse, aynı callback URL'i tekrar
        // ziyaret etmek (ör. tarayıcı geçmişinden) dönemi bir daha ücretsiz
        // uzatmasın veya tekrar aktive etmesin.
        if (SubscriptionPayment::where('conversation_id', $conversationId)->exists()) {
            return $this->alreadyProcessed();
        }

        $amount = $plan->priceFor($billingPeriod);

        if ($result->getStatus() !== 'success') {
            try {
                SubscriptionPayment::create([
                    'subscription_id' => $subscription->id,
                    'client_id' => $subscription->client_id,
                    'amount' => $amount,
                    'status' => 'failed',
                    'conversation_id' => $conversationId,
                    'failure_reason' => $result->getErrorMessage(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return $this->alreadyProcessed();
            }

            return $this->breakout('panel.subscription.checkout', [
                'error' => 'Ödeme başarısız oldu: '.($result->getErrorMessage() ?? 'Bilinmeyen hata'),
            ]);
        }

        $months = $billingPeriod === 'yearly' ? 12 : 1;

        // Ödeme kaydı aboneliği güncellemeden ÖNCE ve aynı transaction'da
        // yazılır: conversation_id unique olduğu için (B8) aynı callback
        // eşzamanlı iki kez gelirse ikincisi INSERT'te takılır ve aboneliğe
        // hiç dokunmadan geri alınır. Yukarıdaki exists() kontrolü bu yarışı
        // tek başına engelleyemiyordu.
        try {
            DB::transaction(function () use ($subscription, $plan, $billingPeriod, $result, $amount, $months, $conversationId) {
                SubscriptionPayment::create([
                    'subscription_id' => $subscription->id,
                    'client_id' => $subscription->client_id,
                    'amount' => $amount,
                    'status' => 'succeeded',
                    'iyzico_payment_id' => $result->getPaymentId(),
                    'conversation_id' => $conversationId,
                    'paid_at' => now(),
                ]);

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
            });
        } catch (UniqueConstraintViolationException) {
            return $this->alreadyProcessed();
        }

        return $this->breakout('panel.subscription.show', ['status' => 'Ödemeniz alındı, aboneliğiniz aktif.']);
    }

    protected function alreadyProcessed(): View
    {
        return $this->breakout('panel.subscription.show', ['status' => 'Bu ödeme zaten işlendi.']);
    }

    /**
     * @param  array<string, string>  $with  Session'a flash edilecek durum/hata mesajları.
     */
    protected function breakout(string $routeName, array $with = []): View
    {
        foreach ($with as $key => $value) {
            session()->flash($key, $value);
        }

        return view('payment.breakout', ['url' => route($routeName)]);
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
