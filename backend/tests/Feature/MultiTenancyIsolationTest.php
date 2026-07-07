<?php

namespace Tests\Feature;

use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenancyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_see_another_users_bot_in_queries(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $botA = Bot::factory()->for($clientA)->create();
        $botB = Bot::factory()->for($clientB)->create();
        $userA = User::factory()->forClient($clientA)->create();

        $this->actingAs($userA);

        $this->assertNull(Bot::find($botB->id));
        $this->assertTrue(Bot::all()->pluck('id')->doesntContain($botB->id));
        $this->assertNotNull(Bot::find($botA->id));
    }

    public function test_user_cannot_view_another_users_bot_via_policy(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $botA = Bot::factory()->for($clientA)->create();
        $botB = Bot::factory()->for($clientB)->create();
        $userA = User::factory()->forClient($clientA)->create();

        // Policy'yi global scope'tan bağımsız test etmek için model scope'suz yükleniyor.
        $botBUnscoped = Bot::withoutGlobalScopes()->find($botB->id);

        $this->assertTrue($userA->can('view', $botA));
        $this->assertFalse($userA->can('view', $botBUnscoped));
    }

    public function test_superadmin_sees_every_bot(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $botA = Bot::factory()->for($clientA)->create();
        $botB = Bot::factory()->for($clientB)->create();
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin);

        $this->assertNotNull(Bot::find($botA->id));
        $this->assertNotNull(Bot::find($botB->id));
        $this->assertTrue($superadmin->can('view', $botA));
        $this->assertTrue($superadmin->can('view', $botB));
    }

    public function test_user_cannot_view_another_users_client_profile_via_policy(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $userA = User::factory()->forClient($clientA)->create();

        $this->assertTrue($userA->can('view', $clientA));
        $this->assertFalse($userA->can('view', $clientB));
    }
}
