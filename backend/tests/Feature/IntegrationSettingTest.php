<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\IntegrationSetting;
use App\Models\User;
use App\Providers\DynamicSettingsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegrationSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superadmin_cannot_access_integrations(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $this->actingAs($user)->get(route('superadmin.integrations.edit'))->assertForbidden();
        $this->actingAs($user)->put(route('superadmin.integrations.update'), [])->assertForbidden();
    }

    public function test_superadmin_can_view_integrations_page(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)->get(route('superadmin.integrations.edit'))->assertOk();
    }

    public function test_superadmin_can_update_non_secret_fields(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->put(route('superadmin.integrations.update'), [
            'google_client_id' => 'test-client-id.apps.googleusercontent.com',
            'mail_host' => 'smtp.example.com',
            'mail_port' => 587,
            'mail_from_address' => 'no-reply@example.com',
            'mail_from_name' => 'Test Platform',
        ]);

        $response->assertRedirect(route('superadmin.integrations.edit'));

        $settings = IntegrationSetting::current();
        $this->assertSame('test-client-id.apps.googleusercontent.com', $settings->google_client_id);
        $this->assertSame('smtp.example.com', $settings->mail_host);
        $this->assertSame(587, $settings->mail_port);
    }

    public function test_secret_fields_are_encrypted_at_rest_and_decrypt_correctly(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)->put(route('superadmin.integrations.update'), [
            'google_client_secret' => 'super-secret-value',
            'mail_password' => 'app-password-123',
            'anthropic_api_key' => 'sk-ant-test-key',
        ]);

        $rawRow = DB::table('integration_settings')->first();
        $this->assertStringNotContainsString('super-secret-value', $rawRow->google_client_secret);
        $this->assertStringNotContainsString('app-password-123', $rawRow->mail_password);
        $this->assertStringNotContainsString('sk-ant-test-key', $rawRow->anthropic_api_key);

        $settings = IntegrationSetting::current();
        $this->assertSame('super-secret-value', $settings->google_client_secret);
        $this->assertSame('app-password-123', $settings->mail_password);
        $this->assertSame('sk-ant-test-key', $settings->anthropic_api_key);
    }

    public function test_blank_secret_field_keeps_existing_value(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)->put(route('superadmin.integrations.update'), [
            'anthropic_api_key' => 'original-key',
        ]);

        $this->actingAs($superadmin)->put(route('superadmin.integrations.update'), [
            'mail_host' => 'smtp.example.com',
            'anthropic_api_key' => '',
        ]);

        $this->assertSame('original-key', IntegrationSetting::current()->anthropic_api_key);
        $this->assertSame('smtp.example.com', IntegrationSetting::current()->mail_host);
    }

    public function test_config_is_overridden_from_stored_settings(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)->put(route('superadmin.integrations.update'), [
            'google_client_id' => 'stored-client-id',
            'google_client_secret' => 'stored-client-secret',
            'anthropic_api_key' => 'stored-anthropic-key',
        ]);

        // DynamicSettingsServiceProvider'ın boot() içinde uyguladığı override'ı
        // görmek için provider'ı yeniden tetikle (test sırasında app zaten
        // önceki config değerleriyle boot olmuştu).
        $this->app->register(DynamicSettingsServiceProvider::class, force: true)->boot();

        $this->assertSame('stored-client-id', config('services.google.client_id'));
        $this->assertSame('stored-client-secret', config('services.google.client_secret'));
        $this->assertSame('stored-anthropic-key', config('claude.api_key'));
    }

    /**
     * Regresyon: bkz. SiteSettingTest / FunnelReportServiceTest'teki eşdeğer
     * test — `database` cache driver'ı zorlayarak ham model yerine attribute
     * dizisi cache'lendiğini doğrular (aksi halde ikinci okuma
     * __PHP_Incomplete_Class döndürüp 500'e yol açar).
     */
    public function test_current_survives_a_real_database_cache_round_trip(): void
    {
        config(['cache.default' => 'database']);
        IntegrationSetting::forgetCache();

        $first = IntegrationSetting::current();
        $second = IntegrationSetting::current();

        $this->assertTrue($second->exists);
        $this->assertSame($first->id, $second->id);

        $second->update(['mail_host' => 'db-cache-test.example.com']);
        IntegrationSetting::forgetCache();
        $this->assertSame('db-cache-test.example.com', IntegrationSetting::current()->mail_host);
    }
}
