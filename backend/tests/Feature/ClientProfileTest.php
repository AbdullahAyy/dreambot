<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_their_ai_profile(): void
    {
        $client = Client::factory()->create(['company_name' => 'Eski Şirket']);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('panel.profile.update'), [
            'company_name' => 'Eski Şirket',
            'description' => 'Deneyimli bir emlak ofisiyiz.',
            'ai_tone' => 'samimi',
        ]);

        $response->assertRedirect(route('panel.profile.edit'));

        $client->refresh();
        $this->assertSame('Deneyimli bir emlak ofisiyiz.', $client->description);
        $this->assertSame('samimi', $client->ai_tone);
    }

    public function test_user_can_update_their_company_name_website_and_sector(): void
    {
        // Google ile kayıt olan kullanıcılar "Yeni Şirket" varsayılanıyla
        // başlıyor (bkz. GoogleAuthController) — bu ekran onu düzeltebilecekleri
        // tek yer.
        $client = Client::factory()->create([
            'company_name' => 'Yeni Şirket',
            'website_url' => null,
            'sector' => null,
        ]);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('panel.profile.update'), [
            'company_name' => 'Ay Dijital Ajans',
            'website_url' => 'https://aydijital.com',
            'sector' => 'Dijital Pazarlama',
        ]);

        $response->assertRedirect(route('panel.profile.edit'));

        $client->refresh();
        $this->assertSame('Ay Dijital Ajans', $client->company_name);
        $this->assertSame('https://aydijital.com', $client->website_url);
        $this->assertSame('Dijital Pazarlama', $client->sector);
    }

    public function test_company_name_is_required(): void
    {
        $client = Client::factory()->create(['company_name' => 'Mevcut Şirket']);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('panel.profile.update'), [
            'company_name' => '',
        ]);

        $response->assertSessionHasErrors('company_name');
        $this->assertSame('Mevcut Şirket', $client->fresh()->company_name);
    }
}
