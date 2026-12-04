<?php

namespace App\Http\Middleware;

use App\Support\BotDomains;
use Closure;
use Illuminate\Http\Middleware\HandleCors;

/**
 * Faz 2.9: framework'ün HandleCors'u + kayıtlı bot domain'leri. embed.js
 * müşteri sitesinin kendi origin'inden /api/v1/track ve /api/v1/bots/{key}
 * çağırır; bu origin'ler statik bir listede tutulamayacağı için istek
 * anında, origin kayıtlı bir bot domain'iyse izin listesine eklenir.
 */
class HandleWidgetCors extends HandleCors
{
    public function handle($request, Closure $next)
    {
        $origin = $request->headers->get('Origin');
        $config = $this->container['config'];
        $allowed = $config->get('cors.allowed_origins', []);

        if ($origin
            && $request->is('api/*')
            && ! in_array($origin, $allowed, true)
            && BotDomains::allowsOrigin($origin)) {
            // Yalnızca bu istek için; bir sonraki istekte temel liste geri gelir.
            $config->set('cors.allowed_origins', [...$allowed, $origin]);

            try {
                return parent::handle($request, $next);
            } finally {
                $config->set('cors.allowed_origins', $allowed);
            }
        }

        return parent::handle($request, $next);
    }
}
