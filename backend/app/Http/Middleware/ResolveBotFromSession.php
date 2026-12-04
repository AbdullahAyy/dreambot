<?php

namespace App\Http\Middleware;

use App\Models\ChatSession;
use App\Services\BotOriginGuard;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `{session}` route parametresinden chat session'ı (ve onun bot'unu) çözer
 * (POST /sessions/{session}/answers|abandon|complete). Bot'un aktif/pasif
 * durumu burada kontrol edilmez — devam eden bir oturumun, bot sonradan
 * pasife alınsa bile tamamlanabilmesi gerekir.
 *
 * session_id'ler sıralı/tahmin edilebilir olduğu ve Origin/Referer başlığı
 * tarayıcı dışı bir istemci tarafından serbestçe sahteleyebildiği için, tek
 * başlarına yetkilendirme için yeterli değiller (bkz. güvenlik denetimi H1).
 * Bu yüzden SessionController::store()'un tek seferlik döndürdüğü token da
 * burada zorunlu tutulur — sadece doğru oturumu başlatan istemci devam
 * çağrılarını yapabilir.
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

        $token = (string) $request->input('session_token', '');
        $validToken = $session->access_token_hash
            && $token !== ''
            && hash_equals($session->access_token_hash, hash('sha256', $token));

        abort_unless($validToken, 403, 'Geçersiz oturum token\'ı.');

        BotOriginGuard::assertOriginAllowed($session->bot, $request);

        $request->attributes->set('bot', $session->bot);
        TenantContext::set($session->bot->client_id, $session->bot->id);
        $request->attributes->set('chatSession', $session);

        return $next($request);
    }
}
