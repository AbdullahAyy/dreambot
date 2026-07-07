<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Kullanıcı bu client kaydına erişebilir mi: ya kendi client'ı, ya da superadmin.
     */
    public function view(User $user, Client $client): bool
    {
        return $user->isSuperadmin() || $user->client_id === $client->id;
    }
}
