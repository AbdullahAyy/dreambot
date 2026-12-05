<?php

use App\Http\Middleware\EnsureOnboardingComplete;
use App\Http\Middleware\EnsureSuperadminHasTwoFactor;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleWidgetCors;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'onboarding.complete' => EnsureOnboardingComplete::class,
            'superadmin.2fa' => EnsureSuperadminHasTwoFactor::class,
        ]);

        // iyzico'nun Checkout Form'dan (3D Secure dahil) döndüğü callback
        // isteği, tarayıcıda oturum/CSRF token'ı olmadan gelebilir.
        // Faz 2.9: CORS'a kayıtlı bot domain'leri + tüm yanıtlara güvenlik header'ları.
        $middleware->replace(HandleCors::class, HandleWidgetCors::class);
        $middleware->append(SecurityHeaders::class);

        // Faz 2.7: panel kullanıcısının client_id'si log/Sentry bağlamına.
        $middleware->appendToGroup('web', SetTenantContext::class);

        $middleware->validateCsrfTokens(except: [
            'payment/iyzico/callback',
            'payment/iyzico/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Faz 2.7: SENTRY_LARAVEL_DSN boşsa Sentry hiçbir şey göndermez.
        Integration::handles($exceptions);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
