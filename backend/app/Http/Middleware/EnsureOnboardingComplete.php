<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Yeni kayıt olan (ve fatura bilgisi/aktif aboneliği eksik olan mevcut)
 * client hesaplarını, panele erişmeden önce sırayla iki zorunlu adımdan
 * geçirir: (1) İşletme/fatura profili, (2) ödemesi tamamlanmış abonelik.
 * Superadmin'ler ve client'ı olmayan hesaplar (olmamalı ama savunma amaçlı)
 * etkilenmez. Adımlardan biri eksikse, o adımın SAYFASI dışında her panel
 * route'u o adıma geri yönlendirilir — kullanıcı ikinci adıma daha
 * birinciyi bitirmeden atlayamaz, birinciyi bitirdikten sonra da geri
 * dönüp orada oyalanamaz (ikinci adıma zorlanır).
 */
class EnsureOnboardingComplete
{
    private const STEP_ONE_ROUTES = ['panel.profile.edit', 'panel.profile.update'];

    private const STEP_TWO_ROUTES = ['panel.subscription.checkout', 'panel.subscription.checkout.start'];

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

        if (! $client->hasActiveSubscription()) {
            if (in_array($routeName, self::STEP_TWO_ROUTES, true)) {
                return $next($request);
            }

            return redirect()->route('panel.subscription.checkout');
        }

        return $next($request);
    }
}
