<?php

namespace App\Providers;

use App\Models\IntegrationSetting;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Superadmin panelinden girilen entegrasyon ayarlarını (Google OAuth, SMTP,
 * Claude API) ilgili config değerlerinin üzerine yazar — DB'de bir değer
 * varsa .env'dekini ezer, yoksa .env fallback olarak kalır (bkz.
 * Superadmin\IntegrationSettingController).
 *
 * try/catch ile sarılı: bu boot() HER process başlangıcında çalışır (web,
 * artisan komutları, queue worker, testler) — integration_settings tablosu
 * henüz yoksa (ilk deploy'da migration çalışmadan önce) veya DB'ye
 * ulaşılamıyorsa sessizce env fallback'e düşer, hiçbir şeyi kırmaz.
 */
class DynamicSettingsServiceProvider extends ServiceProvider
{
    /** .env ile seçildiğinde panel SMTP ayarlarının ezemeyeceği mailer'lar. */
    public const API_MAILERS = ['resend'];

    /**
     * config('mail.default') burada hâlâ .env'den gelen değer: bu provider
     * onu yalnızca API mailer'ı seçili değilse değiştiriyor. (env() değil:
     * config:cache sonrası env() null döner.)
     */
    public static function usesApiMailer(): bool
    {
        return in_array(config('mail.default'), self::API_MAILERS, true);
    }

    public function boot(): void
    {
        try {
            $settings = IntegrationSetting::current();
        } catch (Throwable) {
            return;
        }

        if ($settings->google_client_id) {
            config(['services.google.client_id' => $settings->google_client_id]);
        }

        if ($settings->google_client_secret) {
            config(['services.google.client_secret' => $settings->google_client_secret]);
        }

        if ($settings->mail_host) {
            // Faz 2.8: .env'de bir API mailer'ı (Resend) açıkça seçildiyse
            // panelden girilen SMTP onu ezmez; SMTP ayarları yine 'smtp'
            // mailer'ına yazılır ama varsayılan olmaz.
            if (! self::usesApiMailer()) {
                config(['mail.default' => 'smtp']);
            }

            config([
                'mail.mailers.smtp.host' => $settings->mail_host,
                'mail.mailers.smtp.scheme' => $settings->mail_scheme,
            ]);

            if ($settings->mail_port) {
                config(['mail.mailers.smtp.port' => $settings->mail_port]);
            }

            if ($settings->mail_username) {
                config(['mail.mailers.smtp.username' => $settings->mail_username]);
            }

            if ($settings->mail_password) {
                config(['mail.mailers.smtp.password' => $settings->mail_password]);
            }

            if ($settings->mail_from_address) {
                config(['mail.from.address' => $settings->mail_from_address]);
            }

            if ($settings->mail_from_name) {
                config(['mail.from.name' => $settings->mail_from_name]);
            }
        }

        if ($settings->anthropic_api_key) {
            config(['claude.api_key' => $settings->anthropic_api_key]);
        }

        if ($settings->iyzico_api_key) {
            config(['iyzico.api_key' => $settings->iyzico_api_key]);
        }

        if ($settings->iyzico_secret_key) {
            config(['iyzico.secret_key' => $settings->iyzico_secret_key]);
        }

        // Varsayılan olarak sandbox — superadmin bilinçli olarak production'a
        // geçirmediği sürece kazara canlı tahsilat yapılmaz.
        config(['iyzico.base_url' => $settings->iyzico_sandbox
            ? 'https://sandbox-api.iyzipay.com'
            : 'https://api.iyzipay.com']);
    }
}
