<?php

namespace App\Support;

use Illuminate\Support\Facades\Context;
use Sentry\State\Scope;

use function Sentry\configureScope;

/**
 * Faz 2.7: hata kayıtlarında kiracı bağlamı (client_id, bot_id).
 *
 * Laravel Context'e yazılır: log kayıtlarına eklenir ve kuyruğa atılan
 * job'lara otomatik taşınır (ör. widget isteğinden dispatch edilen
 * ProcessOfferJob). Aynı değerler Sentry scope'una etiket olarak verilir;
 * job tarafında Context::hydrated() ile yeniden uygulanır (AppServiceProvider).
 * Kişisel veri (e-posta, isim, cevaplar) eklenmez.
 */
class TenantContext
{
    public const KEYS = ['client_id', 'bot_id'];

    public static function set(?int $clientId, ?int $botId = null): void
    {
        if ($clientId !== null) {
            Context::add('client_id', $clientId);
        }

        if ($botId !== null) {
            Context::add('bot_id', $botId);
        }

        self::applyToSentry();
    }

    public static function applyToSentry(): void
    {
        $tags = [];
        foreach (self::KEYS as $key) {
            if (Context::has($key)) {
                $tags[$key] = (string) Context::get($key);
            }
        }

        if ($tags === []) {
            return;
        }

        configureScope(function (Scope $scope) use ($tags): void {
            $scope->setTags($tags);
        });
    }
}
