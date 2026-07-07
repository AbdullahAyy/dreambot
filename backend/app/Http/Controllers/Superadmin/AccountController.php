<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\View\View;

/**
 * Superadmin için salt-okunur hesap listesi — eski "ajans paneli müşteri
 * listesi" ekranının yerini alıyor (R1 revizyonu, ajans katmanı kalktı).
 */
class AccountController extends Controller
{
    public function index(): View
    {
        $clients = Client::with(['users', 'bots'])
            ->withCount(['bots', 'sessions'])
            ->latest()
            ->paginate(20);

        return view('superadmin.accounts.index', compact('clients'));
    }
}
