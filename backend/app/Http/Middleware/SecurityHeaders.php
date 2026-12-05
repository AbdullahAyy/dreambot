<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Faz 2.9: güvenlik header'ları (bkz. config/security.php).
 *
 * Widget iframe istisnası: widget'ın kendisi (index.html + embed.js)
 * Laravel'den değil widget CDN'inden servis edilir ve her sitede iframe'e
 * konabilmelidir — onun header'ları docs/deployment.md'deki Nginx
 * örneğinde. Buradaki frame-ancestors/X-Frame-Options yalnızca uygulama
 * (panel, giriş, API) yanıtlarını kapsar. 'self' (DENY değil): iyzico 3DS
 * dönüşü kendi sayfamızdaki iframe'e geliyor.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff', false);
        $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self)', false);
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups', false);

        if ($request->isSecure() && config('security.headers.hsts')) {
            $headers->set('Strict-Transport-Security', $this->hsts(), false);
        }

        // ServeFile vb. kendi CSP'sini koyan yanıtlara dokunma.
        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->enforcedPolicy());
        }

        if (config('security.csp.report_only') && ! config('security.csp.enforce_full')) {
            $headers->set('Content-Security-Policy-Report-Only', $this->fullPolicy(), false);
        }

        return $response;
    }

    private function enforcedPolicy(): string
    {
        return config('security.csp.enforce_full')
            ? $this->fullPolicy()
            : config('security.csp.enforced');
    }

    private function fullPolicy(): string
    {
        $directives = collect(config('security.csp.full'))
            ->map(fn (array $sources, string $directive) => $directive.' '.implode(' ', $sources));

        if ($uri = config('security.csp.report_uri')) {
            $directives->push('report-uri '.$uri);
        }

        return $directives->implode('; ');
    }

    private function hsts(): string
    {
        return 'max-age='.config('security.headers.hsts_max_age')
            .(config('security.headers.hsts_include_subdomains') ? '; includeSubDomains' : '');
    }
}
