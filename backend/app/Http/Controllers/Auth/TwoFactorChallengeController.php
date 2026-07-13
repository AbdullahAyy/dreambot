<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Giriş sırasındaki 2FA doğrulama adımı. `AuthenticatedSessionController::store()`
 * kimlik bilgilerini doğruladıktan sonra kullanıcı 2FA'sı açıksa gerçek
 * `Auth::login()` ÇAĞRILMAZ — bunun yerine kullanıcı ID'si (ve "beni
 * hatırla" tercihi) session'a konup buraya yönlendirilir. Yalnızca burada
 * kod (ya da bir kurtarma kodu) doğrulanınca asıl login gerçekleşir.
 */
class TwoFactorChallengeController extends Controller
{
    private const MAX_ATTEMPTS_PER_MINUTE = 5;

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('two_factor.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $userId = $request->session()->get('two_factor.user_id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $throttleKey = 'two-factor-challenge:'.$userId;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS_PER_MINUTE)) {
            return back()->withErrors(['code' => 'Çok fazla deneme yapıldı, birazdan tekrar deneyin.']);
        }

        $validated = $request->validate(['code' => ['required', 'string']]);

        $user = User::findOrFail($userId);

        if (! $this->codeIsValid($user, $validated['code'], $service)) {
            RateLimiter::hit($throttleKey);

            return back()->withErrors(['code' => 'Kod hatalı, lütfen tekrar deneyin.']);
        }

        RateLimiter::clear($throttleKey);

        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $request->session()->forget('two_factor.user_id');
        $request->session()->regenerate();

        Auth::login($user, $remember);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Ya authenticator uygulamasındaki güncel TOTP kodu, ya da (cihazını
     * kaybeden kullanıcı için) tek kullanımlık bir kurtarma kodu kabul
     * edilir — eşleşen kurtarma kodu, tekrar kullanılamasın diye listeden
     * çıkarılır.
     */
    private function codeIsValid(User $user, string $code, TwoFactorAuthenticationService $service): bool
    {
        if ($user->two_factor_secret && $service->verify($user->two_factor_secret, $code)) {
            return true;
        }

        $recoveryCodes = $user->two_factor_recovery_codes ?? [];
        $normalizedCode = Str::upper(trim($code));
        $matchIndex = collect($recoveryCodes)->search(fn (string $recoveryCode) => Str::upper($recoveryCode) === $normalizedCode);

        if ($matchIndex === false) {
            return false;
        }

        unset($recoveryCodes[$matchIndex]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($recoveryCodes)])->save();

        return true;
    }
}
