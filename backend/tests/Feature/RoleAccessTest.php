<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_is_redirected_to_superadmin_dashboard(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->get(route('dashboard'));

        $response->assertRedirect(route('superadmin.dashboard'));
    }

    public function test_user_is_redirected_to_panel_dashboard(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertRedirect(route('panel.dashboard'));
    }

    public function test_user_cannot_access_superadmin_routes(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->get(route('superadmin.dashboard'));

        $response->assertForbidden();
    }

    public function test_superadmin_cannot_access_panel_routes(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->get(route('panel.dashboard'));

        $response->assertForbidden();
    }
}
