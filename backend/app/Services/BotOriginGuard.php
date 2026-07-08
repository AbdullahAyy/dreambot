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

        abort_if(
            $originHost === null || ! self::hostsMatch($originHost, $bot->domain),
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
