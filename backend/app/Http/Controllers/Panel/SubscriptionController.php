<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing\SubscriptionLifecycle;
use App\Services\Iyzico\IyzicoGateway;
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
     * gömülür (bkz. IyzicoGateway::initializeCheckoutForm). Böylece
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
    public function startCheckout(Request $request, IyzicoGateway $iyzico, SubscriptionLifecycle $lifecycle): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'billing_period' => ['required', 'in:monthly,yearly'],
        ]);

        $plan = Plan::where('id', $validated['plan_id'])->where('is_active', true)->first();

        if (! $plan) {
            return response()->json(['error' => 'Bu plan artık aktif değil.'], 422);
        }

        // Her client'ın kayıtta açılan bir aboneliği var (deneme). Eski
        // hesaplarda yoksa deneme burada başlar; ödeme gelince aktifleşir.
        $client = $request->user()->client;
        $subscription = $client->subscription ?? $lifecycle->startTrial($client);

        $result = $iyzico->initializeCheckoutForm($subscription, $plan, $validated['billing_period'], route('subscription.callback'));

        if ($result->getStatus() !== 'success') {
            return response()->json([
                'error' => 'Ödeme başlatılamadı: '.($result->getErrorMessage() ?? 'Bilinmeyen hata'),
            ], 422);
        }

        return response()->json(['payment_page_url' => $result->getPaymentPageUrl()]);
    }

    public const CANCELLATION_REASONS = [
        'too_expensive' => 'Fiyat yüksek',
        'not_using' => 'Yeterince kullanmıyorum',
        'missing_features' => 'İhtiyacım olan özellikler yok',
        'switching' => 'Başka bir ürüne geçiyorum',
        'temporary' => 'Geçici olarak ara veriyorum',
        'other' => 'Diğer',
    ];

    /**
     * Dönem sonunda iptal (hizmet o zamana kadar sürer). Neden isteğe
     * bağlı: listeden bir seçenek ve/veya serbest not.
     */
    public function cancel(Request $request, SubscriptionLifecycle $lifecycle): RedirectResponse
    {
        $subscription = $request->user()->client->subscription;

        abort_if($subscription === null, 404);

        $validated = $request->validate([
            'reason' => ['nullable', 'in:'.implode(',', array_keys(self::CANCELLATION_REASONS))],
            'reason_note' => ['nullable', 'string', 'max:400'],
        ]);

        if ($subscription->status !== Subscription::ACTIVE) {
            return redirect()->route('panel.subscription.show')
                ->with('error', 'Yalnızca aktif bir abonelik iptal edilebilir.');
        }

        $reason = collect([
            isset($validated['reason']) ? self::CANCELLATION_REASONS[$validated['reason']] : null,
            $validated['reason_note'] ?? null,
        ])->filter(fn ($part) => filled($part))->implode(' — ');

        $lifecycle->scheduleCancellation($subscription, $reason);

        return redirect()->route('panel.subscription.show')
            ->with('status', 'Aboneliğiniz dönem sonunda ('.$subscription->current_period_ends_at?->format('d.m.Y').') iptal edilecek. Bu tarihe kadar iptali geri alabilirsiniz.');
    }

    /** Planlanmış iptali geri alır (dönem bitmeden). */
    public function resume(Request $request, SubscriptionLifecycle $lifecycle): RedirectResponse
    {
        $subscription = $request->user()->client->subscription;

        abort_if($subscription === null, 404);

        if (! $subscription->isCancelScheduled() || ! $subscription->current_period_ends_at?->isFuture()) {
            return redirect()->route('panel.subscription.show')
                ->with('error', 'Geri alınabilecek bir iptal yok.');
        }

        $lifecycle->resume($subscription);

        return redirect()->route('panel.subscription.show')
            ->with('status', 'İptal geri alındı, aboneliğiniz devam ediyor.');
    }
}
