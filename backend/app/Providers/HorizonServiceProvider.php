<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        if ($email = config('horizon.notify_email')) {
            Horizon::routeMailNotificationsTo($email);
        }
    }

    /**
     * Horizon paneli yalnızca superadmin'e açık — yerel ortam dahil.
     * (Horizon varsayılanı `local` ortamda herkese açıktır; bunu bilerek
     * kullanmıyoruz ki yetki kuralı her ortamda aynı test edilebilsin.)
     */
    protected function authorization(): void
    {
        $this->gate();

        Horizon::auth(fn ($request) => Gate::check('viewHorizon', [$request->user()]));
    }

    protected function gate(): void
    {
        Gate::define('viewHorizon', fn (?User $user = null) => (bool) $user?->isSuperadmin());
    }
}
