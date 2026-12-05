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
        $client = Client::factory()->onboarded()->create(['company_name' => 'Eski Şirket']);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('panel.profile.update'), [
            'company_name' => 'Eski Şirket',
            'description' => 'Deneyimli bir emlak ofisiyiz.',
            'ai_tone' => 'samimi',
            ...$this->billingFields(),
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
        $client = Client::factory()->onboarded()->create([
            'company_name' => 'Yeni Şirket',
            'website_url' => null,
            'sector' => null,
        ]);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('panel.profile.update'), [
            'company_name' => 'Ay Dijital Ajans',
            'website_url' => 'https://aydijital.com',
            'sector' => 'Dijital Pazarlama',
            ...$this->billingFields(),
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

    public function test_billing_phone_is_normalized_to_e164(): void
    {
        $client = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($client)->create();

        $this->actingAs($user)->patch(route('panel.profile.update'), [
            'company_name' => $client->company_name,
            ...$this->billingFields(),
            'billing_phone' => '+90 (532) 123-45-67',
        ])->assertSessionHasNoErrors();

        $this->assertSame('+905321234567', $client->fresh()->billing_phone);
    }

    public function test_billing_phone_is_required_and_must_be_a_turkish_number(): void
    {
        $client = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($client)->create();

        foreach (['', '12345', '+44 20 7946 0958'] as $phone) {
            $this->actingAs($user)->patch(route('panel.profile.update'), [
                'company_name' => $client->company_name,
                ...$this->billingFields(),
                'billing_phone' => $phone,
            ])->assertSessionHasErrors('billing_phone');
        }
    }

    /**
     * Profil formu fatura alanlarını da zorunlu tutuyor (onboarding 1. adımı).
     *
     * @return array<string, string>
     */
    private function billingFields(): array
    {
        return [
            'billing_type' => 'company',
            'legal_name' => 'Örnek Ltd. Şti.',
            'tax_number' => '1234567890',
            'tax_office' => 'Kadıköy',
            'billing_address' => 'Örnek Mah. Test Sok. No: 1',
            'billing_city' => 'İstanbul',
            'billing_district' => 'Kadıköy',
            'billing_postal_code' => '34710',
            'billing_phone' => '0532 123 45 67',
        ];
    }
}
