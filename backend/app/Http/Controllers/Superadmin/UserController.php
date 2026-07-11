<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Platformdaki tüm kullanıcıların listesi — isim/email'e göre arama ve
     * role göre filtre destekler (bkz. Superadmin\AccountController ile aynı
     * desen, ama hesap değil kullanıcı bazında). Süperadmin ekleme/silme bu
     * ekrandan yapılır (bkz. store/destroy).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role');

        $users = User::query()
            ->with(['client' => fn ($query) => $query->withCount(['bots', 'sessions']), 'client.subscription.pricingPlan'])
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

    public function create(): View
    {
        return view('superadmin.users.create');
    }

    /**
     * Yeni bir süperadmin hesabı oluşturur — client_id kasıtlı olarak
     * atanmaz (superadmin'lerin bir client'ı yok, bkz. User::isSuperadmin).
     * role/client_id/password_set_at diğer register akışlarındaki gibi
     * mass-assignment dışında doğrudan atanıyor.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->role = 'superadmin';
        $user->client_id = null;
        $user->email_verified_at = now();
        $user->password_set_at = now();
        $user->save();

        return redirect()->route('superadmin.users.index')->with('status', 'Süperadmin eklendi.');
    }

    /**
     * Sadece süperadmin hesapları buradan silinebilir — normal müşteri
     * hesapları (Client + bot + tüm geçmiş veri) çok daha büyük bir işlem,
     * kasıtlı olarak bu ekranın kapsamı dışında tutuldu. Kendi hesabını
     * silmek de engellenir, aksi halde superadmin kendini kilitleyebilir.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->role !== 'superadmin') {
            return back()->withErrors(['user' => 'Sadece süperadmin hesapları buradan silinebilir.']);
        }

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Kendi hesabınızı silemezsiniz.']);
        }

        $user->delete();

        return redirect()->route('superadmin.users.index')->with('status', 'Süperadmin silindi.');
    }
}
