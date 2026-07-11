<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Iyzico\IyzicoClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    /**
     * Client'ın dreambot abonelik planı ve kayıtlı ödeme yönteminin
     * (varsa) görünümü — bkz. Subscription modelindeki not: ham kart
     * verisi hiç tutulmaz, yalnızca iyzico'nun döndürdüğü marka/son 4 hane.
     */
    public function show(Request $request): View
    {
        $subscription = $request->user()->client->subscription;

        return view('panel.subscription.show', [
            'subscription' => $subscription,
            'payments' => $subscription
                ? $subscription->payments()->latest('paid_at')->latest('id')->get()
                : collect(),
        ]);
    }

    public function checkout(Request $request): View
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
        $client = $request->user()->client;

        // Onboarding tamamlanmadan (bkz. EnsureOnboardingComplete) bu sayfa
        // login/register ekranlarıyla aynı (guest) tasarımda gösterilir.
        if (! $client->isFullyOnboarded()) {
            return view('onboarding.subscription', ['plans' => $plans]);
        }

        return view('panel.subscription.checkout', [
            'plans' => $plans,
            'subscription' => $client->subscription,
            'onboarding' => false,
        ]);
    }

    /**
     * Aboneliğin plan_id/billing_period alanları BURADA yazılmaz —
     * seçilen plan/dönem yalnızca iyzico'ya gönderilen conversationId'ye
     * gömülür (bkz. IyzicoClient::initializeCheckoutForm). Böylece
     * kullanıcı ödemeyi tamamlamadan (örn. ucuz planı ödeyip callback'e
     * dönmeden önce) ikinci bir checkout başlatıp aynı satırı farklı bir
     * plana çekse bile, callback yalnızca KENDİ token'ının gömdüğü
     * plan/tutarı uygular — satırın o anki durumuna hiç bakmaz.
     *
     * JSON döner (redirect değil) — checkout ekranı ödeme sayfasını tam
     * sayfa yönlendirme yerine kendi domain'inde bir modal içinde iframe
     * olarak açıyor. Bu sayede tarayıcı üst pencere hiç iyzico'ya
     * geçmiyor: hem "ayrı ekrana atma" güven sorunu çözülüyor hem de
     * SameSite=Lax çerez politikası yüzünden callback dönüşünde oturumun
     * kaybolması (kullanıcının tekrar login olmak zorunda kalması) önleniyor.
     */
    public function startCheckout(Request $request, IyzicoClient $iyzico): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'billing_period' => ['required', 'in:monthly,yearly'],
        ]);

        $plan = Plan::where('id', $validated['plan_id'])->where('is_active', true)->first();

        if (! $plan) {
            return response()->json(['error' => 'Bu plan artık aktif değil.'], 422);
        }

        $client = $request->user()->client;
        $subscription = $client->subscription()->firstOrNew();

        if (! $subscription->exists) {
            $subscription->client_id = $client->id;
            $subscription->status = 'trialing';
            $subscription->save();
        }

        $result = $iyzico->initializeCheckoutForm($subscription, $plan, $validated['billing_period'], route('subscription.callback'));

        if ($result->getStatus() !== 'success') {
            return response()->json([
                'error' => 'Ödeme başlatılamadı: '.($result->getErrorMessage() ?? 'Bilinmeyen hata'),
            ], 422);
        }

        return response()->json(['payment_page_url' => $result->getPaymentPageUrl()]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->client->subscription;

        abort_unless($subscription, 404);

        $subscription->update(['cancel_at_period_end' => true]);

        return redirect()->route('panel.subscription.show')
            ->with('status', 'Aboneliğiniz dönem sonunda ('.$subscription->current_period_ends_at?->format('d.m.Y').') iptal edilecek.');
    }
}
