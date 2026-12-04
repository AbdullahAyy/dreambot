<?php

/*
| Faz 2.9 — güvenlik sertleştirme ayarları.
| Header'lar: App\Http\Middleware\SecurityHeaders
| CORS: config/cors.php + App\Http\Middleware\HandleWidgetCors
| Rate limit'ler: App\Providers\AppServiceProvider::configureRateLimiting()
*/

$widgetOrigin = (static function (?string $url): ?string {
    $parts = $url ? parse_url($url) : false;

    if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return null;
    }

    return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
})(env('WIDGET_URL', 'http://localhost:5173'));

return [

    'widget_origin' => $widgetOrigin,

    'headers' => [
        // HSTS yalnızca HTTPS isteklerinde gönderilir. Production'da domain
        // ve tüm alt alanlar HTTPS'e geçtikten sonra preload düşünülebilir.
        'hsts' => (bool) env('SECURITY_HSTS', true),
        'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
        'hsts_include_subdomains' => (bool) env('SECURITY_HSTS_INCLUDE_SUBDOMAINS', false),
    ],

    'csp' => [
        // Her zaman UYGULANAN küçük politika: hiçbir script/stil kaynağını
        // kısıtlamaz, yalnızca clickjacking ve base/object enjeksiyonunu keser.
        // frame-ancestors 'self': panel sayfaları başka sitelerde iframe'e
        // konamaz; iyzico 3DS dönüşü kendi sayfamızdaki iframe'e geldiği için
        // 'self' gerekli. (Widget iframe'i Laravel'den değil, widget
        // CDN'inden servis edilir; onun header'ları docs/deployment.md'de.)
        'enforced' => "frame-ancestors 'self'; base-uri 'self'; object-src 'none'",

        // Tam politika şimdilik yalnızca RAPOR modunda (Content-Security-
        // Policy-Report-Only): bir şey kırmaz, ihlaller CSP_REPORT_URI'ye
        // (ör. Sentry'nin security endpoint'i) gider. İhlaller temizlenince
        // CSP_ENFORCE_FULL=true ile uygulanır.
        'report_only' => (bool) env('CSP_REPORT_ONLY', true),
        'enforce_full' => (bool) env('CSP_ENFORCE_FULL', false),
        'report_uri' => env('CSP_REPORT_URI'),
        'full' => [
            'default-src' => ["'self'"],
            // Alpine.js (standart build) 'unsafe-eval' ister; Blade'deki
            // satır içi script'ler nonce'a geçirilene kadar 'unsafe-inline'.
            'script-src' => array_filter(["'self'", "'unsafe-inline'", "'unsafe-eval'", 'https://unpkg.com', 'https://cdn.jsdelivr.net', $widgetOrigin]),
            'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.bunny.net'],
            'font-src' => ["'self'", 'data:', 'https://fonts.bunny.net'],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:'],
            'connect-src' => array_values(array_filter(["'self'", $widgetOrigin, 'https://*.sentry.io', 'https://*.ingest.sentry.io'])),
            'frame-src' => array_values(array_filter(["'self'", $widgetOrigin, 'https://*.iyzipay.com', 'https://*.iyzico.com'])),
            'form-action' => ["'self'", 'https://*.iyzipay.com', 'https://*.iyzico.com', 'https://accounts.google.com'],
            'frame-ancestors' => ["'self'"],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ],
    ],

    'cors' => [
        // Widget CDN'i dışında ek origin'ler (virgülle ayrılmış, tam origin:
        // https://ornek.com). Kayıtlı bot domain'leri otomatik eklenir.
        'extra_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_EXTRA_ORIGINS', ''))))),
        // Kayıtlı bot domain listesi bu kadar saniye cache'lenir (bot
        // kaydedildiğinde/silindiğinde ayrıca temizlenir).
        'bot_domains_cache_seconds' => 600,
    ],

    'rate_limits' => [
        // Aynı IP'den, aynı bot için dakikada istek (NAT arkasındaki ofisler
        // düşünülerek). Ayrıca IP başına tüm botlar için toplam üst sınır.
        'widget_per_ip_and_bot' => (int) env('RATE_LIMIT_WIDGET_PER_MINUTE', 120),
        'widget_per_ip' => (int) env('RATE_LIMIT_WIDGET_PER_IP_PER_MINUTE', 600),
        // Giriş: LoginRequest ayrıca e-posta+IP başına 5 başarısız denemede kilitler.
        'login_per_ip' => 20,
        'register_per_ip_per_minute' => 5,
        'register_per_ip_per_hour' => 20,
        'password_email_per_ip_per_minute' => 3,
        'password_email_per_ip_per_hour' => 10,
        'password_reset_per_ip' => 5,
        'two_factor_per_ip' => 10,
        'verification_per_user' => 6,
        'password_confirm_per_user' => 5,
        'downloads_per_ip' => 60,
    ],

];
