<?php

namespace App\Support;

use App\Models\Bot;
use Illuminate\Support\Facades\Cache;

/**
 * Faz 2.9: CORS için kayıtlı bot domain'leri (normalize: küçük harf, "www."
 * öneki yok). Liste cache'lenir; Bot kaydedilince/silinince temizlenir.
 */
class BotDomains
{
    private const CACHE_KEY = 'cors:bot-domains:v1';

    /** @return list<string> */
    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, config('security.cors.bot_domains_cache_seconds', 600), fn () => Bot::query()
            ->whereNotNull('domain')
            ->whereNull('banned_at')
            ->pluck('domain')
            ->map(fn (string $domain) => self::normalizeHost(self::hostOf($domain) ?? $domain))
            ->filter()
            ->unique()
            ->values()
            ->all());
    }

    public static function allowsOrigin(string $origin): bool
    {
        $parts = parse_url($origin);

        if (! is_array($parts) || ! in_array($parts['scheme'] ?? null, ['https', 'http'], true) || empty($parts['host'])) {
            return false;
        }

        // Production'da yalnızca HTTPS müşteri siteleri.
        if (app()->isProduction() && $parts['scheme'] !== 'https') {
            return false;
        }

        return in_array(self::normalizeHost($parts['host']), self::all(), true);
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** Panelde "https://ornek.com/yol" gibi girilmiş domain'leri de kabul et. */
    private static function hostOf(string $value): ?string
    {
        return str_contains($value, '://') ? parse_url($value, PHP_URL_HOST) : null;
    }

    private static function normalizeHost(string $host): string
    {
        return strtolower(preg_replace('/^www\./i', '', trim($host)));
    }
}
