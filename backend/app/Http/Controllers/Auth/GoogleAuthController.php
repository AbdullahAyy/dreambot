<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Google ile giriş hem kayıt hem login akışı olarak çalışır (R1 revizyonu
     * ile aynı desen: RegisteredUserController::store()'daki Client + User +
     * varsayılan Bot oluşturma mantığı burada birebir tekrarlanıyor). role/
     * client_id/google_id kasıtlı olarak User::Fillable dışında tutulduğu
     * için (bkz. RegisteredUserController) burada da doğrudan alan ataması
     * kullanılıyor, hiçbir zaman mass-assignment değil.
     */
    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google ile giriş sırasında bir hata oluştu, lütfen tekrar deneyin.',
            ]);
        }

        if (! $googleUser->getEmail()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google hesabınızdan e-posta bilgisi alınamadı, lütfen normal kayıt formunu kullanın.',
            ]);
        }

        $user = User::where('google_id', $googleUser->getId())->first()
            ?? User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            // Superadmin hesapları Google ile giriş yapamaz (bkz. görev
            // kapsamı) — google_id daha önce bağlanmış olsa bile (örn. bir
            // kullanıcı sonradan superadmin'e yükseltilirse) bu kontrol
            // atlanmamalı, bu yüzden en üstte ve koşulsuz.
            if ($user->isSuperadmin()) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Süperadmin hesapları Google ile giriş yapamaz. Lütfen şifrenizle giriş yapın.',
                ]);
            }

            if (! $user->google_id) {
                $user->google_id = $googleUser->getId();
                $user->email_verified_at ??= now();
                $user->save();
            }

            Auth::login($user);

            return redirect()->intended(route('dashboard', absolute: false));
        }

        $user = DB::transaction(function () use ($googleUser) {
            $client = Client::create([
                'company_name' => $googleUser->getName() ?: 'Yeni Şirket',
            ]);

            $user = new User([
                'name' => $googleUser->getName() ?: 'Google Kullanıcısı',
                'email' => $googleUser->getEmail(),
                'password' => Hash::make(Str::random(40)),
            ]);
            $user->client_id = $client->id;
            $user->role = 'user';
            $user->google_id = $googleUser->getId();
            $user->email_verified_at = now();
            $user->save();

            $client->bots()->create([
                'name' => $client->company_name.' Bot',
                'public_key' => Str::random(32),
                'is_active' => true,
                'welcome_message' => 'Merhaba! Size özel bir teklif hazırlamak için birkaç soru soracağım.',
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
