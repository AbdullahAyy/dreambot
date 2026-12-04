<?php

namespace Tests\Feature\Billing;

use App\Models\Client;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Iyzico\IyzicoClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B2 (yol-haritasi.md Faz 1.4): iyzico'ya sahte alıcı bilgisi (TC
 * 11111111111, +905000000000, hep İstanbul) yerine client'ın gerçek
 * fatura profili gider.
 */
class IyzicoBuyerDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_buyer_uses_real_billing_profile(): void
    {
        $client = Client::factory()->create([
            'billing_type' => 'company',
            'legal_name' => 'Piksel Dijital Ltd. Şti.',
            'tax_number' => '1234567890',
            'tax_office' => 'Konak',
            'billing_address' => 'Deneme Cad. No: 42',
            'billing_city' => 'İzmir',
            'billing_district' => 'Konak',
            'billing_postal_code' => '35210',
            'billing_phone' => '+905321234567',
        ]);
        User::factory()->forClient($client)->create(['name' => 'Deniz Kaya', 'email' => 'deniz@piksel.test']);
        $subscription = Subscription::factory()->for($client)->create();

        $buyer = app(IyzicoClient::class)->buyerFor($subscription);

        $this->assertSame('Deniz', $buyer->getName());
        $this->assertSame('Kaya', $buyer->getSurname());
        $this->assertSame('deniz@piksel.test', $buyer->getEmail());
        $this->assertSame('1234567890', $buyer->getIdentityNumber());
        $this->assertSame('+905321234567', $buyer->getGsmNumber());
        $this->assertSame('İzmir', $buyer->getCity());
        $this->assertSame('35210', $buyer->getZipCode());
        $this->assertSame('Deneme Cad. No: 42 Konak/İzmir', $buyer->getRegistrationAddress());

        $address = app(IyzicoClient::class)->addressFor($client);

        $this->assertSame('Piksel Dijital Ltd. Şti.', $address->getContactName());
        $this->assertSame('İzmir', $address->getCity());
        $this->assertSame('35210', $address->getZipCode());
        $this->assertSame('Deneme Cad. No: 42 Konak/İzmir', $address->getAddress());
    }

    public function test_individual_buyer_uses_legal_name_and_national_id(): void
    {
        $client = Client::factory()->create([
            'billing_type' => 'individual',
            'legal_name' => 'Ayşe Nur Yılmaz',
            'tax_number' => '10000000146',
            'billing_address' => 'Örnek Mah. 1. Sok. No: 3',
            'billing_city' => 'Ankara',
            'billing_district' => 'Çankaya',
            'billing_postal_code' => '06690',
            'billing_phone' => '+905551112233',
        ]);
        User::factory()->forClient($client)->create(['name' => 'Hesap Sahibi']);
        $subscription = Subscription::factory()->for($client)->create();

        $buyer = app(IyzicoClient::class)->buyerFor($subscription);

        $this->assertSame('Ayşe Nur', $buyer->getName());
        $this->assertSame('Yılmaz', $buyer->getSurname());
        $this->assertSame('10000000146', $buyer->getIdentityNumber());
        $this->assertSame('Ankara', $buyer->getCity());
        $this->assertSame('06690', $buyer->getZipCode());
    }

    public function test_placeholder_values_are_never_sent(): void
    {
        $client = Client::factory()->withBillingProfile()->create(['billing_phone' => null]);
        User::factory()->forClient($client)->create();
        $subscription = Subscription::factory()->for($client)->create();

        $buyer = app(IyzicoClient::class)->buyerFor($subscription);

        $this->assertNotSame('11111111111', $buyer->getIdentityNumber());
        // Telefon girilmemiş eski kayıtlarda sahte numara yerine alan boş kalır.
        $this->assertNull($buyer->getGsmNumber());
    }
}
