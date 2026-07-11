<?php

namespace App\Services;

use App\Models\Bot;
use Illuminate\Http\Request;

/**
 * Public widget endpoint'lerinin, bot'un domain alanında kayıtlı olmayan bir
 * origin'den çağrılmasını engeller (Görev 4.2). Bot'un domain'i boşsa
 * (henüz ayarlanmamışsa) kontrol atlanır — ama bu sadece production dışı
 * ortamlarda geçerli (geliştirme/test sırasında widget'ın çalışabilmesi
 * için). Production'da domain'i boş bir bot, herhangi bir origin'in genel
 * API'sini çağırmasına izin vermemeli (bkz. güvenlik denetimi L6).
 *
 * Widget'ın kendi iframe'i (WIDGET_URL — embed.js ile aynı CDN) her zaman
 * güvenilir kabul edilir: embed.js zaten kendi ilk çağrısını (trackVisit/
 * fetchBotConfig) müşteri sayfasının gerçek origin'inden yapıp domain
 * kontrolünü orada uyguluyor; iframe içindeki React app'in (api.js —
 * getBotInfo/startSession/vb.) kendi Origin'i her zaman bizim CDN'imiz
 * olacağı için (hiçbir müşteri domain'i ile asla eşleşmez), bu istisna
 * olmadan iframe hiçbir zaman açılamaz/session başlatamaz (bkz. 2026-07-08
 * canlıda tespit edilen bug — bubble görünüyor ama tıklamaya tepki
 * vermiyordu, mascot/tema hiç yüklenmiyordu).
 */
class BotOriginGuard
{
    public static function assertOriginAllowed(Bot $bot, Request $request): void
    {
        if (blank($bot->domain) && ! app()->isProduction()) {
            return;
        }

        $origin = $request->headers->get('Origin') ?? $request->headers->get('Referer');
        $originHost = $origin ? parse_url($origin, PHP_URL_HOST) : null;

        abort_if($originHost === null, 403, 'Bu bot bu domain için yapılandırılmamış.');

        // $bot->domain boşsa (production'da bile, yukarıdaki erken dönüş
        // sadece production DIŞI ortam için) hostsMatch()'i hiç çağırma —
        // metod string bekliyor, null geçilirse TypeError ile 500 patlıyordu
        // (canlıda tespit edildi: domain'i boş herhangi bir bot, gerçek bir
        // ziyaretçi taracıyısından Origin header'ı geldiği anda kırılıyordu).
        // Bunun yerine doğrudan aşağıdaki widget CDN fallback kontrolüne düş.
        if (filled($bot->domain) && self::hostsMatch($originHost, $bot->domain)) {
            return;
        }

        $widgetHost = parse_url(config('services.widget.url'), PHP_URL_HOST);

        abort_if(
            $widgetHost === null || ! self::hostsMatch($originHost, $widgetHost),
            403,
            'Bu bot bu domain için yapılandırılmamış.',
        );
    }

    protected static function hostsMatch(string $originHost, string $botDomain): bool
    {
        $normalize = fn (string $host) => strtolower(preg_replace('/^www\./', '', $host));

        return $normalize($originHost) === $normalize($botDomain);
    }
}
