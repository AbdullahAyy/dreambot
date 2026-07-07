<?php

namespace App\Http\Middleware;

use App\Models\ChatSession;
use App\Services\BotOriginGuard;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `{session}` route parametresinden chat session'ı (ve onun bot'unu) çözer
 * (POST /sessions/{session}/answers|abandon|complete). Bot'un aktif/pasif
 * durumu burada kontrol edilmez — devam eden bir oturumun, bot sonradan
 * pasife alınsa bile tamamlanabilmesi gerekir.
 */
class ResolveBotFromSession
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeSession = $request->route('session');
        $session = $routeSession instanceof ChatSession ? $routeSession : ChatSession::find($routeSession);

        abort_if(! $session, 404);

        BotOriginGuard::assertOriginAllowed($session->bot, $request);

        $request->attributes->set('bot', $session->bot);
        $request->attributes->set('chatSession', $session);

        return $next($request);
    }
}
