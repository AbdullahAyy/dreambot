<?php

namespace App\Http\Middleware;

use App\Models\Subscription;
use App\Services\Billing\SubscriptionLifecycle;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Client hesaplarını panele erişmeden önce sırayla iki adımdan geçirir:
 * (1) İşletme/fatura profili, (2) hizmeti süren bir abonelik: kartsız
 * 14 günlük deneme (K6, kayıtta başlar), ödemeli abonelik ya da dönemi
 * bitmemiş planlanmış iptal. Deneme veya abonelik bitince plan seçimine
 * yönlendirilir.
 * Superadmin'ler ve client'ı olmayan hesaplar (olmamalı ama savunma amaçlı)
 * etkilenmez. Adımlardan biri eksikse, o adımın SAYFASI dışında her panel
 * route'u o adıma geri yönlendirilir — kullanıcı ikinci adıma daha
 * birinciyi bitirmeden atlayamaz, birinciyi bitirdikten sonra da geri
 * dönüp orada oyalanamaz (ikinci adıma zorlanır).
 */
class EnsureOnboardingComplete
{
    private const STEP_ONE_ROUTES = ['panel.profile.edit', 'panel.profile.update'];

    // Hizmeti durmuş (deneme bitmiş, past_due, iptal) client'ın erişebildiği
    // sayfalar: plan seçimi ve past_due'da gecikmiş ödemeyi yeni kartla ödeme.
    private const STEP_TWO_ROUTES = [
        'panel.subscription.checkout', 'panel.subscription.checkout.start',
        'panel.subscription.card', 'panel.subscription.card.start',
    ];

    public function __construct(private readonly SubscriptionLifecycle $lifecycle) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isSuperadmin()) {
            return $next($request);
        }

        $client = $user->client;

        if (! $client) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if (! $client->hasCompletedBillingProfile()) {
            if (in_array($routeName, self::STEP_ONE_ROUTES, true)) {
                return $next($request);
            }

            return redirect()->route('panel.profile.edit');
        }

        // Deneme süresi özelliğinden önce kayıt olmuş ve hiç abonelik
        // başlatmamış hesaplar da bir kez deneme hakkı alır.
        if (! $client->subscription) {
            $this->lifecycle->startTrial($client);
        }

        if (! $client->hasActiveSubscription()) {
            if (in_array($routeName, self::STEP_TWO_ROUTES, true)) {
                return $next($request);
            }

            // past_due (dunning): gecikmiş ödemeyi kart güncelleme ekranından öde.
            return redirect()->route($client->subscription?->status === Subscription::PAST_DUE
                ? 'panel.subscription.card'
                : 'panel.subscription.checkout');
        }

        return $next($request);
    }
}
