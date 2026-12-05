<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Superadmin hesapları 2FA olmadan yönetim ekranlarına erişemez
 * (yol-haritasi.md Faz 1.1). 2FA'sı kapalı superadmin, 2FA'yı
 * etkinleştirebileceği profil sayfasına yönlendirilir; profil ve 2FA
 * route'ları bu middleware'in dışında kaldığı için döngü oluşmaz.
 * Normal kullanıcılar etkilenmez.
 */
class EnsureSuperadminHasTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isSuperadmin() && ! $user->hasTwoFactorEnabled()) {
            if ($request->expectsJson()) {
                abort(403, 'Superadmin hesapları için iki faktörlü doğrulama zorunlu.');
            }

            return redirect()->route('profile.edit')->with('status', 'two-factor-required');
        }

        return $next($request);
    }
}
