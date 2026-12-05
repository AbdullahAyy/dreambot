<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\PaymentCheckout;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\PlanChanger;
use App\Services\Billing\Pricing;
use App\Services\Billing\SubscriptionLifecycle;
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

        $subscription = $client->subscription;

        return view('panel.subscription.checkout', [
            'plans' => $plans,
            'subscription' => $subscription,
            'onboarding' => false,
            // Aktif abonede plan seçimi ödeme formu değil plan değişikliği (B5) olur.
            'changeMode' => $subscription?->status === Subscription::ACTIVE,
        ]);
    }

    /**
     * Yeni abonelik / yeniden abonelik için Checkout Form başlatır. Seçilen
     * plan, dönem ve tutar PaymentCheckout kaydında saklanır; callback ve
     * webhook aboneliğin o anki satırına değil bu kayda güvenir.
     *
     * JSON döner: checkout ekranı iyzico'nun sayfasını kendi domain'inde
     * bir modal içindeki iframe'de açar (bkz. PaymentCallbackController).
     */
    public function startCheckout(Request $request, CheckoutService $checkouts, SubscriptionLifecycle $lifecycle): JsonResponse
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

        if ($subscription->status === Subscription::ACTIVE) {
            return response()->json(['error' => 'Aboneliğiniz aktif. Plan değiştirmek için plan değişikliği ekranını kullanın.'], 422);
        }

        [, $result] = $checkouts->start($subscription, PaymentCheckout::SUBSCRIBE, $plan, $validated['billing_period']);

        if ($result->getStatus() !== 'success') {
            return response()->json([
                'error' => 'Ödeme başlatılamadı: '.($result->getErrorMessage() ?? 'Bilinmeyen hata'),
            ], 422);
        }

        return response()->json(['payment_page_url' => $result->getPaymentPageUrl()]);
    }

    /**
     * Kart güncelleme (Faz 3b). past_due abonelikte gecikmiş yenileme yeni
     * kartla ödenir (dunning'den kurtarma); diğer durumlarda kart 1 TL'lik
     * doğrulama tahsilatıyla değiştirilir, tahsilat hemen iptal edilir.
     */
    public function card(Request $request, Pricing $pricing): View|RedirectResponse
    {
        $subscription = $request->user()->client->subscription;

        if (! $subscription?->hasStoredCard() || ! in_array($subscription->status, [Subscription::ACTIVE, Subscription::PAST_DUE, Subscription::CANCEL_SCHEDULED], true)) {
            return redirect()->route('panel.subscription.checkout');
        }

        return view('panel.subscription.card', [
            'subscription' => $subscription,
            'recovery' => $subscription->status === Subscription::PAST_DUE,
            'amount' => $subscription->status === Subscription::PAST_DUE
                ? $pricing->renewal($subscription, now())->charge
                : CheckoutService::CARD_VERIFICATION_AMOUNT,
        ]);
    }

    public function startCardUpdate(Request $request, CheckoutService $checkouts): JsonResponse
    {
        $subscription = $request->user()->client->subscription;

        if (! $subscription?->hasStoredCard() || ! in_array($subscription->status, [Subscription::ACTIVE, Subscription::PAST_DUE, Subscription::CANCEL_SCHEDULED], true)) {
            return response()->json(['error' => 'Güncellenecek bir kart yok.'], 422);
        }

        $purpose = $subscription->status === Subscription::PAST_DUE ? PaymentCheckout::RECOVERY : PaymentCheckout::CARD_UPDATE;
        [, $result] = $checkouts->start($subscription, $purpose);

        if ($result->getStatus() !== 'success') {
            return response()->json([
                'error' => 'Ödeme başlatılamadı: '.($result->getErrorMessage() ?? 'Bilinmeyen hata'),
            ], 422);
        }

        return response()->json(['payment_page_url' => $result->getPaymentPageUrl()]);
    }

    /** Plan değişikliği önizlemesi (B5): bugün ne ödeneceği / ne zaman geçileceği. */
    public function previewChange(Request $request, Pricing $pricing): View|RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'billing_period' => ['required', 'in:monthly,yearly'],
        ]);
        $subscription = $request->user()->client->subscription;

        if ($subscription?->status !== Subscription::ACTIVE) {
            return redirect()->route('panel.subscription.checkout');
        }

        $plan = Plan::where('id', $validated['plan_id'])->where('is_active', true)->firstOrFail();

        return view('panel.subscription.change', [
            'subscription' => $subscription,
            'quote' => $pricing->planChange($subscription, $plan, $validated['billing_period']),
        ]);
    }

    public function change(Request $request, PlanChanger $changer): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'billing_period' => ['required', 'in:monthly,yearly'],
        ]);
        $subscription = $request->user()->client->subscription;
        abort_if($subscription === null, 404);

        $plan = Plan::where('id', $validated['plan_id'])->where('is_active', true)->firstOrFail();
        $result = $changer->change($subscription, $plan, $validated['billing_period']);

        if (! $result['ok']) {
            return redirect()->route('panel.subscription.show')->with('error', $result['error'] ?? 'Plan değiştirilemedi.');
        }

        $quote = $result['quote'];

        return redirect()->route('panel.subscription.show')->with('status', $quote->isUpgrade()
            ? "Planınız {$plan->name} olarak değiştirildi."
                .($quote->charge > 0 ? ' Tahsil edilen: '.number_format($quote->charge, 2, ',', '.').' ₺.' : '')
            : "Planınız {$quote->effectiveAt->format('d.m.Y')} tarihinde {$plan->name} olarak değişecek.");
    }

    public function cancelChange(Request $request, SubscriptionLifecycle $lifecycle): RedirectResponse
    {
        $subscription = $request->user()->client->subscription;
        abort_if($subscription === null, 404);

        $lifecycle->cancelScheduledPlanChange($subscription);

        return redirect()->route('panel.subscription.show')->with('status', 'Planlanan plan değişikliği iptal edildi.');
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
