<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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
    public function callback(Request $request): RedirectResponse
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

            // Daha önce hiç avatar seçmemiş (ne hazır ne özel yükleme) bir
            // hesap Google'a bağlanıyorsa, Google fotoğrafını devral —
            // kullanıcının kendi seçtiği bir avatarın üzerine yazılmaz.
            if (! $user->avatar && $googleUser->getAvatar()) {
                if ($avatarPath = $this->storeGoogleAvatar($googleUser->getAvatar())) {
                    $user->avatar = $avatarPath;
                    $user->save();
                }
            }

            // 2FA açık olan bir hesap Google ile giriş yaparken de aynı
            // doğrulama adımından geçmeli — bkz. AuthenticatedSessionController::store()'daki
            // aynı desen (Auth::login henüz çağrılmadı, session'a sadece
            // user id konup 2FA challenge'a yönlendiriliyor).
            if ($user->hasTwoFactorEnabled()) {
                session(['two_factor.user_id' => $user->id, 'two_factor.remember' => false]);

                return redirect()->route('two-factor.challenge');
            }

            $request->session()->regenerate();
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

            // is_active=false: yeni bot'un henüz hiç sorusu yok, e-posta
            // tipi bir soru eklenip akış yayınlanmadan (bkz.
            // Bot::isReadyForActivation) widget'ta hiçbir şey sormayan
            // "aktif" görünen bir bot bırakmayalım.
            $client->bots()->create([
                'name' => $client->company_name.' Bot',
                'public_key' => Str::random(32),
                'is_active' => false,
                'welcome_message' => 'Merhaba! Size özel bir teklif hazırlamak için birkaç soru soracağım.',
            ]);

            return $user;
        });

        // Dış HTTP çağrısı olduğu için DB transaction'ın dışında: indirme
        // başarısız/yavaş olsa bile kayıt işlemini bloklamamalı.
        if ($googleUser->getAvatar() && ($avatarPath = $this->storeGoogleAvatar($googleUser->getAvatar()))) {
            $user->avatar = $avatarPath;
            $user->save();
        }

        event(new Registered($user));

        $request->session()->regenerate();
        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }

    /**
     * Google'ın profil fotoğrafı URL'ini indirip 'avatars' diskine (özel
     * yükleme ile aynı yere) kaydeder. İndirme başarısız olursa null döner,
     * kayıt/giriş akışını bozmaz — kullanıcı gri silüetle devam eder.
     */
    private function storeGoogleAvatar(string $url): ?string
    {
        try {
            $response = Http::timeout(5)->get($url);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $extension = match ($response->header('Content-Type')) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg',
        };

        $path = 'avatars/'.Str::random(40).'.'.$extension;

        Storage::disk('public')->put($path, $response->body());

        return $path;
    }
}
