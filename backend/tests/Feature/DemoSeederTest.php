<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use App\Models\Client;
use App\Models\Offer;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_usable_local_data(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, User::where('role', 'superadmin')->count());
        $this->assertSame(2, Client::count());
        Client::all()->each(fn (Client $client) => $this->assertTrue($client->isFullyOnboarded()));
        $this->assertTrue(ChatSession::where('status', 'completed')->exists());
        $this->assertTrue(ChatSession::where('status', 'abandoned')->exists());
        $this->assertTrue(Offer::where('email_status', 'sent')->exists());
        $this->assertTrue(Offer::where('email_status', 'failed')->exists());
    }

    public function test_demo_client_user_can_browse_the_panel(): void
    {
        $this->seed(DemoSeeder::class);

        $user = User::where('email', 'musteri1@ornek.test')->firstOrFail();
        $session = ChatSession::whereHas('offer')
            ->whereIn('bot_id', $user->client->bots()->pluck('id'))
            ->firstOrFail();

        $this->actingAs($user)->get(route('panel.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('panel.sessions.index'))->assertOk();
        $this->actingAs($user)->get(route('panel.sessions.show', $session))->assertOk();
        $this->actingAs($user)->get(route('panel.reports.index'))->assertOk();
        $this->actingAs($user)->get(route('panel.subscription.show'))->assertOk();
    }
}
