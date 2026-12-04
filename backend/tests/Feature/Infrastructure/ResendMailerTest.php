<?php

namespace Tests\Feature\Infrastructure;

use App\Models\IntegrationSetting;
use App\Models\User;
use App\Providers\DynamicSettingsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Tests\TestCase;

/**
 * Faz 2.8: Resend mail driver'ı env ile seçilir; yerelde Mailpit (smtp) kalır.
 */
class ResendMailerTest extends TestCase
{
    use RefreshDatabase;

    private function bootDynamicSettings(): void
    {
        IntegrationSetting::forgetCache();
        (new DynamicSettingsServiceProvider($this->app))->boot();
        Mail::purge();
    }

    private function panelSmtp(): void
    {
        IntegrationSetting::current()->update([
            'mail_host' => 'smtp.panel.example',
            'mail_port' => 587,
            'mail_from_address' => 'teklif@panel.example',
            'mail_from_name' => 'Panel Adı',
        ]);
    }

    public function test_resend_can_be_selected_via_env(): void
    {
        config(['mail.default' => 'resend', 'services.resend.key' => 're_test_key']);
        Mail::purge();

        $this->assertInstanceOf(ResendTransport::class, Mail::mailer()->getSymfonyTransport());
    }

    public function test_panel_smtp_settings_do_not_override_resend(): void
    {
        config(['mail.default' => 'resend', 'services.resend.key' => 're_test_key']);
        $this->panelSmtp();

        $this->bootDynamicSettings();

        $this->assertSame('resend', config('mail.default'));
        $this->assertInstanceOf(ResendTransport::class, Mail::mailer()->getSymfonyTransport());
        // Gönderen bilgisi panelden gelmeye devam eder.
        $this->assertSame('teklif@panel.example', config('mail.from.address'));
        $this->assertSame('smtp.panel.example', config('mail.mailers.smtp.host'));
    }

    public function test_panel_smtp_settings_still_apply_when_env_uses_smtp(): void
    {
        config(['mail.default' => 'smtp']);
        $this->panelSmtp();

        $this->bootDynamicSettings();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertInstanceOf(SmtpTransport::class, Mail::mailer()->getSymfonyTransport());
        $this->assertSame('smtp.panel.example', config('mail.mailers.smtp.host'));
    }

    public function test_integrations_page_explains_that_smtp_is_unused_under_resend(): void
    {
        config(['mail.default' => 'resend']);

        $this->actingAs(User::factory()->superadmin()->create())
            ->get(route('superadmin.integrations.edit'))
            ->assertOk()
            ->assertSee('data-testid="api-mailer-notice"', false);
    }
}
