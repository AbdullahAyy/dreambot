<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Faz 2.7: oturum açmış panel kullanıcısının client_id'sini log ve
 * Sentry bağlamına ekler. Widget API istekleri için bağlam
 * ResolveBotFromPublicKey / ResolveBotFromSession'da eklenir.
 */
class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($clientId = $request->user()?->client_id) {
            TenantContext::set($clientId);
        }

        return $next($request);
    }
}
