<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Platformdaki tüm kullanıcıların salt-okunur listesi — isim/email'e
     * göre arama ve role göre filtre destekler (bkz. Superadmin\AccountController
     * ile aynı desen, ama hesap değil kullanıcı bazında).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role');

        $users = User::query()
            ->with(['client' => fn ($query) => $query->withCount(['bots', 'sessions'])])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when(in_array($role, ['user', 'superadmin'], true), fn ($query) => $query->where('role', $role))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('superadmin.users.index', compact('users', 'search', 'role'));
    }
}
