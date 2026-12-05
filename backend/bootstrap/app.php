<?php

use App\Http\Middleware\EnsureOnboardingComplete;
use App\Http\Middleware\EnsureSuperadminHasTwoFactor;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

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
        $middleware->validateCsrfTokens(except: [
            'payment/iyzico/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
