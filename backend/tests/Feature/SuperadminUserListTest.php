<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminUserListTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superadmin_cannot_access_user_list(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $this->actingAs($user)->get(route('superadmin.users.index'))->assertForbidden();
    }

    public function test_superadmin_sees_every_registered_user(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $clientA = Client::factory()->create(['company_name' => 'Ajans A']);
        $clientB = Client::factory()->create(['company_name' => 'Ajans B']);
        $userA = User::factory()->forClient($clientA)->create(['name' => 'Ayşe Yılmaz']);
        $userB = User::factory()->forClient($clientB)->create(['name' => 'Mehmet Demir']);

        $response = $this->actingAs($superadmin)->get(route('superadmin.users.index'));

        $response->assertOk()
            ->assertSee('Ayşe Yılmaz')
            ->assertSee('Mehmet Demir')
            ->assertSee('Ajans A')
            ->assertSee('Ajans B');
    }

    public function test_search_filters_by_name_or_email(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $client = Client::factory()->create();
        User::factory()->forClient($client)->create(['name' => 'Zeynep Kaya', 'email' => 'zeynep@ornek.test']);
        User::factory()->forClient($client)->create(['name' => 'Ali Veli', 'email' => 'ali@ornek.test']);

        $response = $this->actingAs($superadmin)->get(route('superadmin.users.index', ['q' => 'zeynep']));

        $response->assertOk()->assertSee('Zeynep Kaya')->assertDontSee('Ali Veli');
    }

    public function test_role_filter_shows_only_matching_role(): void
    {
        $superadmin = User::factory()->superadmin()->create(['name' => 'Baş Yönetici']);
        $client = Client::factory()->create();
        User::factory()->forClient($client)->create(['name' => 'Normal Kullanıcı']);

        $response = $this->actingAs($superadmin)->get(route('superadmin.users.index', ['role' => 'superadmin']));

        $response->assertOk()->assertSee('Baş Yönetici')->assertDontSee('Normal Kullanıcı');
    }
}
