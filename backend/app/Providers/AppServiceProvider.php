<?php

namespace App\Providers;

use App\Support\TenantContext;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Faz 2.7: job'a taşınan kiracı bağlamını worker'daki Sentry scope'una uygula.
        Context::hydrated(fn () => TenantContext::applyToSentry());

        //
    }
}
