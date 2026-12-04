<?php

/*
| Faz 2.9: CORS yalnızca widget API'si (api/*) için ve yalnızca:
| - widget CDN'inin origin'i (WIDGET_URL — iframe içindeki React uygulaması),
| - kayıtlı bot domain'leri (embed.js müşteri sitesinden track/bot bilgisi
|   çağırır; bkz. App\Http\Middleware\HandleWidgetCors — istek anında eklenir),
| - CORS_EXTRA_ORIGINS.
| Asıl yetki kontrolü yine BotOriginGuard'da: CORS yalnızca tarayıcı
| tarafındaki ek bir katman.
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],

    // Not: config dosyaları alfabetik yüklendiği için burada
    // config('security.*') henüz yok; değerler env'den hesaplanıyor.
    'allowed_origins' => array_values(array_unique(array_filter([
        (static function (?string $url): ?string {
            $p = $url ? parse_url($url) : false;

            return is_array($p) && isset($p['scheme'], $p['host'])
                ? $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '')
                : null;
        })(env('WIDGET_URL', 'http://localhost:5173')),
        ...array_map('trim', explode(',', (string) env('CORS_EXTRA_ORIGINS', ''))),
    ]))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 3600,

    // Widget çerez/oturum kullanmaz (session_token gövdede gider).
    'supports_credentials' => false,

];
