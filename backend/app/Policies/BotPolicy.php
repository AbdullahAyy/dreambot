<?php

namespace App\Policies;

use App\Models\Bot;
use App\Models\User;

class BotPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Bot $bot): bool
    {
        return $this->owns($user, $bot);
    }

    public function update(User $user, Bot $bot): bool
    {
        return $this->owns($user, $bot);
    }

    public function delete(User $user, Bot $bot): bool
    {
        return $this->owns($user, $bot);
    }

    /**
     * Kullanıcı bu bot'a erişebilir mi: kendi client'ının bot'u, ya da superadmin.
     */
    protected function owns(User $user, Bot $bot): bool
    {
        return $user->isSuperadmin() || $user->client_id === $bot->client_id;
    }
}
