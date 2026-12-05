<?php

namespace App\Providers;

use App\Services\Iyzico\IyzicoClient;
use App\Services\Iyzico\IyzicoGateway;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Faz 3.5: iyzico bir arayüz arkasında; testler fake ile değiştirir.
        $this->app->bind(IyzicoGateway::class, IyzicoClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Faz 2.7: job'a taşınan kiracı bağlamını worker'daki Sentry scope'una uygula.
        Context::hydrated(fn () => TenantContext::applyToSentry());

        $this->configureRateLimiting();
    }

    /**
     * Faz 2.9: isimli rate limiter'lar. Önceden rotalarda isimsiz
     * `throttle:X,1` kullanılıyordu; isimsiz throttle'ın anahtarı yalnızca
     * IP olduğu için login, register, şifre sıfırlama ve widget API AYNI
     * sayacı paylaşıyordu (ör. 3 hatalı login şifre sıfırlamayı kilitliyor,
     * aynı NAT'taki ziyaretçiler widget'ta toplam 60/dk'ya sıkışıyordu).
     * Her limiter'ın anahtarı adıyla öneklenir.
     */
    private function configureRateLimiting(): void
    {
        // Değerler istek anında okunur (config değişikliği/testler için).
        $limits = fn (string $key): int => (int) config("security.rate_limits.{$key}");
        $ip = fn (Request $request) => (string) $request->ip();

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute($limits('login_per_ip'))->by('login|'.$ip($request)));

        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute($limits('register_per_ip_per_minute'))->by('register|m|'.$ip($request)),
            Limit::perHour($limits('register_per_ip_per_hour'))->by('register|h|'.$ip($request)),
        ]);

        RateLimiter::for('password-email', fn (Request $request) => [
            Limit::perMinute($limits('password_email_per_ip_per_minute'))->by('password-email|m|'.$ip($request)),
            Limit::perHour($limits('password_email_per_ip_per_hour'))->by('password-email|h|'.$ip($request)),
        ]);

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute($limits('password_reset_per_ip'))->by('password-reset|'.$ip($request)));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute($limits('two_factor_per_ip'))->by('two-factor|'.$ip($request)));

        RateLimiter::for('verification', fn (Request $request) => Limit::perMinute($limits('verification_per_user'))
            ->by('verification|'.($request->user()?->getAuthIdentifier() ?? $ip($request))));

        RateLimiter::for('password-confirm', fn (Request $request) => Limit::perMinute($limits('password_confirm_per_user'))
            ->by('password-confirm|'.($request->user()?->getAuthIdentifier() ?? $ip($request))));

        RateLimiter::for('downloads', fn (Request $request) => Limit::perMinute($limits('downloads_per_ip'))->by('downloads|'.$ip($request)));

        // Widget API: IP + bot başına, ayrıca IP başına toplam üst sınır.
        RateLimiter::for('widget', function (Request $request) use ($limits, $ip) {
            $bot = $request->route('public_key')
                ?? $request->input('bot_public_key')
                ?? 'session:'.$request->route('session');

            return [
                Limit::perMinute($limits('widget_per_ip_and_bot'))->by('widget|'.$ip($request).'|'.$bot),
                Limit::perMinute($limits('widget_per_ip'))->by('widget-ip|'.$ip($request)),
            ];
        });
    }
}
