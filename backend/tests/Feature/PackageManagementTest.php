<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_package(): void
    {
        $client = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->post(route('panel.packages.store'), [
            'name' => 'Başlangıç',
            'price' => 5000,
            'price_type' => 'fixed',
            'description' => 'Temel paket',
            'features' => ['Özellik 1', 'Özellik 2'],
            'delivery_time' => '1 hafta',
            'target_audience' => 'KOBİ',
        ]);

        $response->assertRedirect(route('panel.packages.index'));
        $this->assertDatabaseHas('packages', [
            'client_id' => $client->id,
            'name' => 'Başlangıç',
            'price' => 5000,
        ]);
    }

    public function test_user_can_update_their_own_package(): void
    {
        $client = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($client)->create();
        $package = Package::factory()->for($client)->create(['name' => 'Eski Ad']);

        $response = $this->actingAs($user)->put(route('panel.packages.update', $package), [
            'name' => 'Yeni Ad',
            'price' => 7500,
            'price_type' => 'monthly',
        ]);

        $response->assertRedirect(route('panel.packages.index'));
        $this->assertSame('Yeni Ad', $package->fresh()->name);
    }

    public function test_user_cannot_update_another_users_package(): void
    {
        $clientA = Client::factory()->onboarded()->create();
        $clientB = Client::factory()->onboarded()->create();
        $userA = User::factory()->forClient($clientA)->create();
        $packageB = Package::factory()->for($clientB)->create();

        $response = $this->actingAs($userA)->put(route('panel.packages.update', $packageB), [
            'name' => 'Ele geçirilmiş',
            'price' => 1,
            'price_type' => 'fixed',
        ]);

        // Package artık BelongsToClient kullanıyor (bkz. güvenlik denetimi
        // M1): route-model-binding userA için packageB'yi hiç bulamıyor,
        // policy'ye ulaşmadan 404 dönüyor — Bot'taki davranışla tutarlı.
        $response->assertNotFound();
        $this->assertNotSame('Ele geçirilmiş', $packageB->fresh()->name);
    }

    public function test_user_can_delete_their_own_package(): void
    {
        $client = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($client)->create();
        $package = Package::factory()->for($client)->create();

        $response = $this->actingAs($user)->delete(route('panel.packages.destroy', $package));

        $response->assertRedirect(route('panel.packages.index'));
        $this->assertDatabaseMissing('packages', ['id' => $package->id]);
    }
}
