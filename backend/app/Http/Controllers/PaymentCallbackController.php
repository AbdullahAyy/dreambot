<?php

namespace App\Http\Controllers;

use App\Models\PaymentCheckout;
use App\Services\Billing\CheckoutOutcome;
use App\Services\Billing\CheckoutService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * iyzico'nun Checkout Form'dan (3D Secure dahil) döndüğü, oturumsuz
 * gelebilen callback (bkz. bootstrap/app.php CSRF istisnası). İşin
 * kendisi CheckoutService::complete'te: webhook da aynı yere düşer
 * (bkz. IyzicoWebhookController). Kullanıcı 3DS sonrası pencereyi
 * kapatırsa callback hiç gelmez; ödeme webhook ile tamamlanır.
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
    public function iyzicoCheckout(Request $request, CheckoutService $checkouts): View
    {
        $token = $request->input('token');

        // Prod'da LOG_LEVEL=warning: düşük trafikli, kritik bir uç nokta;
        // sessizce atlanan bir callback'i teşhis edebilmek için warning.
        Log::warning('iyzico callback alındı', [
            'has_token' => (bool) $token,
            'method' => $request->method(),
        ]);

        if (! $token) {
            return $this->breakout('panel.subscription.checkout', ['error' => 'Ödeme sonucu alınamadı.']);
        }

        $outcome = $checkouts->complete((string) $token, 'callback');
        $purpose = $outcome->checkout?->purpose;

        return match ($outcome->result) {
            CheckoutOutcome::SUCCEEDED => $this->breakout('panel.subscription.show', ['status' => match ($purpose) {
                PaymentCheckout::CARD_UPDATE => 'Kartınız güncellendi. Doğrulama için çekilen 1 TL iade edildi.',
                PaymentCheckout::RECOVERY => 'Ödemeniz alındı, kartınız güncellendi ve aboneliğiniz yeniden aktif.',
                default => 'Ödemeniz alındı, aboneliğiniz aktif.',
            }]),
            CheckoutOutcome::FAILED => $this->breakout(
                $purpose === PaymentCheckout::SUBSCRIBE ? 'panel.subscription.checkout' : 'panel.subscription.card',
                ['error' => 'Ödeme başarısız oldu: '.($outcome->message ?? 'Bilinmeyen hata')],
            ),
            CheckoutOutcome::ALREADY_PROCESSED => $this->breakout('panel.subscription.show', ['status' => 'Bu ödeme zaten işlendi.']),
            CheckoutOutcome::ERROR => $this->breakout('panel.subscription.show', [
                'error' => 'Ödemeniz alındı ancak işlenirken bir sorun oluştu. Ekibimiz bilgilendirildi; tekrar ödeme yapmayın.',
            ]),
            default => $this->breakout('panel.subscription.show', ['error' => 'Abonelik bulunamadı.']),
        };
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
}
