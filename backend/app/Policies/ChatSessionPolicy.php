<?php

namespace App\Policies;

use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\User;

class ChatSessionPolicy
{
    public function view(User $user, ChatSession $session): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        // Bot'un BelongsToClient global scope'u, oturum açan kullanıcının
        // client'ına ait olmayan bot'ları normalde görünmez kılar — burada
        // asıl kontrol ettiğimiz şey tam olarak bu farklılık olduğu için
        // scope'u bilerek atlıyoruz, aksi halde $session->bot her zaman null
        // dönüp yanlışlıkla erişimi reddeder (ya da izin verir).
        $bot = Bot::withoutGlobalScope('client')->find($session->bot_id);

        return $bot !== null && $user->client_id === $bot->client_id;
    }
}
