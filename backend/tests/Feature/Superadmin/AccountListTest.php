<?php

namespace Tests\Feature\Superadmin;

use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountListTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superadmin_cannot_access_accounts_list(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('superadmin.accounts.index'))->assertForbidden();
    }

    public function test_superadmin_sees_accounts_with_bot_status(): void
    {
        $client = Client::factory()->create(['company_name' => 'Test Şirketi']);
        Bot::factory()->for($client)->create(['is_active' => true]);
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->get(route('superadmin.accounts.index'));

        $response->assertOk();
        $response->assertSee('Test Şirketi');
        $response->assertSee(route('bots.toggle-active', $client->bots->first()));
    }
}
