<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superadmin_cannot_access_settings(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $this->actingAs($user)->get(route('superadmin.settings.edit'))->assertForbidden();
        $this->actingAs($user)->put(route('superadmin.settings.update'), [])->assertForbidden();
    }

    public function test_superadmin_can_view_settings_page(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)->get(route('superadmin.settings.edit'))->assertOk();
    }

    public function test_superadmin_can_update_seo_fields(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->put(route('superadmin.settings.update'), [
            'site_name' => 'Örnek Platform',
            'meta_title' => 'Örnek Platform · Otomatik Teklif',
            'meta_description' => 'Kısa bir açıklama.',
        ]);

        $response->assertRedirect(route('superadmin.settings.edit'));
        $this->assertSame('Örnek Platform', SiteSetting::current()->site_name);
        $this->assertSame('Örnek Platform · Otomatik Teklif', SiteSetting::current()->displayTitle());
    }

    public function test_superadmin_can_upload_and_remove_favicon(): void
    {
        Storage::fake('public');
        $superadmin = User::factory()->superadmin()->create();

        $upload = $this->actingAs($superadmin)->put(route('superadmin.settings.update'), [
            'favicon' => UploadedFile::fake()->image('favicon.png', 32, 32),
        ]);
        $upload->assertRedirect();

        $settings = SiteSetting::current();
        $this->assertNotNull($settings->favicon);
        Storage::disk('public')->assertExists($settings->favicon);

        $storedPath = $settings->favicon;

        $remove = $this->actingAs($superadmin)->put(route('superadmin.settings.update'), [
            'remove_favicon' => '1',
        ]);
        $remove->assertRedirect();

        $this->assertNull(SiteSetting::current()->favicon);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_update_busts_the_cached_settings(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        // Prime the cache with the default (empty) row.
        SiteSetting::current();

        $this->actingAs($superadmin)->put(route('superadmin.settings.update'), [
            'site_name' => 'Yeni İsim',
        ]);

        $this->assertSame('Yeni İsim', SiteSetting::current()->site_name);
    }

    public function test_guest_layout_reflects_updated_site_name(): void
    {
        SiteSetting::current()->update(['site_name' => 'Özel Marka']);
        SiteSetting::forgetCache();

        $this->get(route('login'))->assertSee('Özel Marka');
    }
}
