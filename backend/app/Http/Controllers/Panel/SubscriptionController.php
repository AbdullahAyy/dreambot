<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Iyzico\IyzicoClient;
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
        ]);
    }

    public function checkout(Request $request): View
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        return view('panel.subscription.checkout', [
            'plans' => $plans,
            'subscription' => $request->user()->client->subscription,
        ]);
    }

    public function startCheckout(Request $request, IyzicoClient $iyzico): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'billing_period' => ['required', 'in:monthly,yearly'],
        ]);

        $client = $request->user()->client;
        $subscription = $client->subscription()->firstOrNew();

        if (! $subscription->exists) {
            $subscription->client_id = $client->id;
            $subscription->status = 'trialing';
        }

        $subscription->plan_id = $validated['plan_id'];
        $subscription->billing_period = $validated['billing_period'];
        $subscription->save();

        $result = $iyzico->initializeCheckoutForm($subscription, route('subscription.callback'));

        if ($result->getStatus() !== 'success') {
            return redirect()->route('panel.subscription.checkout')
                ->with('error', 'Ödeme başlatılamadı: '.($result->getErrorMessage() ?? 'Bilinmeyen hata'));
        }

        return redirect()->away($result->getPaymentPageUrl());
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
