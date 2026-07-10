<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Platform genelinde tek satırlık entegrasyon ayarları (Google OAuth, SMTP,
 * Claude API) — superadmin panelinden yönetilir, config değerlerini
 * DynamicSettingsServiceProvider üzerinden ezer (.env karşılıkları fallback
 * olarak kalır). Sadece Superadmin\IntegrationSettingController üzerinden
 * dokunulduğu için mass-assignment burada User'daki gibi bir güvenlik
 * riski taşımıyor.
 *
 * `current()` ham model örneğini değil `getAttributes()` çıktüsünü
 * cache'ler — bkz. SiteSetting: protected alanlar PHP serialize()'da NUL
 * byte içeren anahtarlarla saklanır, `cache` tablosunun utf8mb4 kolonu
 * bunu bozup unserialize()'ı __PHP_Incomplete_Class'a düşürebilir.
 * `encrypted` cast'lı alanlar getAttributes()'ta hâlâ şifreli (ciphertext)
 * haldedir — cache'e düz metin sızmaz, decrypt sadece erişimde olur.
 */
#[Fillable([
    'google_client_id', 'google_client_secret',
    'mail_host', 'mail_port', 'mail_scheme', 'mail_username', 'mail_password',
    'mail_from_address', 'mail_from_name',
    'anthropic_api_key',
    'iyzico_api_key', 'iyzico_secret_key', 'iyzico_sandbox',
])]
#[Hidden(['google_client_secret', 'mail_password', 'anthropic_api_key', 'iyzico_api_key', 'iyzico_secret_key'])]
class IntegrationSetting extends Model
{
    private const CACHE_KEY = 'integration_settings:current';

    protected function casts(): array
    {
        return [
            'google_client_secret' => 'encrypted',
            'mail_password' => 'encrypted',
            'anthropic_api_key' => 'encrypted',
            'iyzico_api_key' => 'encrypted',
            'iyzico_secret_key' => 'encrypted',
            'iyzico_sandbox' => 'boolean',
            'mail_port' => 'integer',
        ];
    }

    public static function current(): self
    {
        $attributes = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => self::query()->firstOrCreate([])->getAttributes()
        );

        return (new self)->newFromBuilder($attributes);
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
