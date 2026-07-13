<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP (Google Authenticator vb. uyumlu) 2FA — kurulum sırasında üretilen
 * secret, kullanıcı ilk kodu doğru girene kadar `User::two_factor_confirmed_at`
 * boş kalır (bkz. User::hasTwoFactorEnabled()).
 */
class TwoFactorAuthenticationService
{
    public function __construct(private readonly Google2FA $google2fa)
    {
    }

    public function generateSecretKey(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    /**
     * Authenticator uygulamasında taranacak QR kodu — inline SVG olarak
     * döner, harici bir görsel üretim servisine (ör. Google Charts API,
     * artık kullanımdan kalktı) ihtiyaç duymaz.
     */
    public function generateQrCodeSvg(User $user, string $secret): string
    {
        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret,
        );

        $renderer = new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($qrCodeUrl);
    }

    public function verify(string $secret, string $code): bool
    {
        return $this->google2fa->verifyKey($secret, $code, 2) !== false;
    }

    /**
     * @return array<int, string>
     */
    public function generateRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(fn () => Str::random(10).'-'.Str::random(10))
            ->all();
    }
}
