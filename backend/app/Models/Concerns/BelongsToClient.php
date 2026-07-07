<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * client_id sütunu bulunan modelleri (örn. Bot), oturum açmış kullanıcının
 * kendi client'ıyla otomatik olarak sınırlar. Superadmin için kısıtlama yok.
 */
trait BelongsToClient
{
    protected static function bootBelongsToClient(): void
    {
        static::addGlobalScope('client', function (Builder $builder) {
            $user = Auth::user();

            if (! $user) {
                return;
            }

            if ($user->isSuperadmin()) {
                return;
            }

            $table = $builder->getModel()->getTable();

            if ($user->client_id !== null) {
                $builder->where("{$table}.client_id", $user->client_id);
            } else {
                $builder->whereRaw('1 = 0');
            }
        });
    }
}
