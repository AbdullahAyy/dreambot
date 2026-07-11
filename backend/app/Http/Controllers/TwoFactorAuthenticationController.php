<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Profilim > 2FA ekranındaki kurulum/iptal akışı — giriş sırasındaki
 * asıl doğrulama adımı için bkz. Auth\TwoFactorChallengeController.
 * İki ayrı controller olması bilinçli: biri "auth" (giriş yapmış)
 * middleware'i altında, diğeri "guest" altında (henüz tam login
 * olmamış bir kullanıcı) çalışıyor.
 */
class TwoFactorAuthenticationController extends Controller
{
    /**
     * Secret üretir (henüz ONAYLANMAMIŞ durumda — `two_factor_confirmed_at`
     * boş kalır) ve QR kodunu göstermek üzere yönlendirir. Zaten aktifse
     * tekrar üretmez, aksi halde authenticator uygulamasındaki mevcut
     * girişi sessizce geçersiz kılardı.
     */
    public function enable(Request $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            $user->forceFill([
                'two_factor_secret' => $service->generateSecretKey(),
                'two_factor_recovery_codes' => null,
            ])->save();
        }

        return redirect()->route('two-factor.setup');
    }

    public function setup(Request $request, TwoFactorAuthenticationService $service): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('profile.edit');
        }

        abort_unless($user->two_factor_secret, 404);

        return view('profile.two-factor-setup', [
            'qrCodeSvg' => $service->generateQrCodeSvg($user, $user->two_factor_secret),
        ]);
    }

    public function confirm(Request $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->two_factor_secret, 404);

        // Giriş sırasındaki 2FA challenge'daki (Auth\TwoFactorChallengeController)
        // ile aynı 5/dk sınır — bu uç nokta da 6 haneli bir TOTP kodunu
        // doğruladığından aynı brute-force riskine açık.
        $throttleKey = 'two-factor-confirm:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors(['code' => 'Çok fazla deneme yapıldı, birazdan tekrar deneyin.']);
        }

        $validated = $request->validate(['code' => ['required', 'string']]);

        if (! $service->verify($user->two_factor_secret, $validated['code'])) {
            RateLimiter::hit($throttleKey);

            return back()->withErrors(['code' => 'Girilen kod hatalı, lütfen tekrar deneyin.']);
        }

        RateLimiter::clear($throttleKey);

        $recoveryCodes = $service->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $recoveryCodes,
        ])->save();

        return redirect()->route('two-factor.recovery-codes')
            ->with('status', '2FA etkinleştirildi.')
            ->with('freshRecoveryCodes', $recoveryCodes);
    }

    /**
     * Şifre onayı gerektirir (bkz. route middleware `password.confirm`) —
     * 2FA'yı bir saldırganın kapatıp devre dışı bırakmasını zorlaştırır.
     */
    public function disable(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->route('profile.edit')->with('status', 'two-factor-disabled');
    }

    public function recoveryCodes(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->hasTwoFactorEnabled(), 404);

        return view('profile.two-factor-recovery-codes', [
            'recoveryCodes' => session('freshRecoveryCodes') ?? $user->two_factor_recovery_codes ?? [],
        ]);
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactorAuthenticationService $service): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->hasTwoFactorEnabled(), 404);

        $recoveryCodes = $service->generateRecoveryCodes();

        $user->forceFill(['two_factor_recovery_codes' => $recoveryCodes])->save();

        return redirect()->route('two-factor.recovery-codes')->with('freshRecoveryCodes', $recoveryCodes);
    }
}
