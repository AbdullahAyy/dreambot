<?php

namespace App\Http\Middleware;

use App\Models\Bot;
use App\Services\BotOriginGuard;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `public_key` route parametresinden ya da istek gövdesindeki `bot_public_key`
 * alanından bot'u çözer (GET /bots/{public_key}, POST /sessions, POST /track).
 * Bulunamayan/pasif bot 404, domain eşleşmeyen origin 403 döner.
 */
class ResolveBotFromPublicKey
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $publicKey = $request->route('public_key') ?? $request->input('bot_public_key');

        $bot = Bot::where('public_key', $publicKey)->where('is_active', true)->first();

        abort_if(! $bot, 404);

        BotOriginGuard::assertOriginAllowed($bot, $request);

        $request->attributes->set('bot', $bot);
        TenantContext::set($bot->client_id, $bot->id);

        return $next($request);
    }
}
