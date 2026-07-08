<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    /**
     * Client'ın dreambot abonelik planı ve kayıtlı ödeme yönteminin
     * (varsa) salt-okunur görünümü — bkz. Subscription modelindeki not:
     * henüz bir ödeme sağlayıcısına bağlı değil, ham kart verisi hiç tutulmaz.
     */
    public function show(Request $request): View
    {
        $subscription = $request->user()->client->subscription;

        return view('panel.subscription.show', [
            'subscription' => $subscription,
        ]);
    }
}
