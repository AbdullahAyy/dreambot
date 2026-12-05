<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_name' => $this->faker->company(),
            'website_url' => $this->faker->url(),
            'sector' => $this->faker->randomElement([
                'E-ticaret', 'Emlak', 'Sağlık', 'Eğitim', 'Restoran', 'Hukuk', 'Danışmanlık',
            ]),
            'description' => $this->faker->realText(200),
            'social_links' => [
                'instagram' => 'https://instagram.com/'.$this->faker->userName(),
            ],
        ];
    }

    /**
     * Onboarding'in 1. adımı (fatura profili) tamamlanmış client —
     * bkz. Client::hasCompletedBillingProfile().
     */
    public function withBillingProfile(): static
    {
        return $this->state(fn () => [
            'billing_type' => 'company',
            'legal_name' => $this->faker->company().' Ltd. Şti.',
            'tax_number' => '1234567890',
            'tax_office' => 'Kadıköy',
            'billing_address' => 'Örnek Mah. Test Sok. No: 1',
            'billing_city' => 'İstanbul',
            'billing_district' => 'Kadıköy',
            'billing_postal_code' => '34710',
            'billing_phone' => '+905321234567',
        ]);
    }

    /**
     * Onboarding'i tamamen bitmiş client: fatura profili + aktif abonelik.
     * Panel ekranlarını test eden testler bunu kullanmalı, aksi halde
     * EnsureOnboardingComplete her isteği profil/checkout'a yönlendirir.
     */
    public function onboarded(): static
    {
        return $this->withBillingProfile()->afterCreating(function (Client $client) {
            Subscription::factory()->for($client)->create();
        });
    }
}
