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
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('panel.profile.update'), [
            'description' => 'Deneyimli bir emlak ofisiyiz.',
            'ai_tone' => 'samimi',
        ]);

        $response->assertRedirect(route('panel.profile.edit'));

        $client->refresh();
        $this->assertSame('Deneyimli bir emlak ofisiyiz.', $client->description);
        $this->assertSame('samimi', $client->ai_tone);
    }
}
