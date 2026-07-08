<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogleUser(string $id, ?string $email, ?string $name = 'Test Kullanıcı'): SocialiteUser
    {
        return (new SocialiteUser)->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'avatar' => 'https://example.com/avatar.png',
        ]);
    }

    public function test_redirect_route_sends_to_google(): void
    {
        Socialite::fake('google');

        $this->get(route('auth.google.redirect'))->assertRedirect();
    }

    public function test_new_google_user_creates_client_user_and_bot(): void
    {
        Socialite::fake('google', $this->fakeGoogleUser('google-123', 'yeni@example.com', 'Yeni Kullanıcı'));

        $response = $this->get(route('auth.google.callback'));

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'yeni@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('user', $user->role);
        $this->assertSame('google-123', $user->google_id);
        $this->assertNotNull($user->client_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->client->bots()->first());
    }

    public function test_existing_user_matched_by_email_logs_in_and_backfills_google_id(): void
    {
        $client = Client::factory()->create();
        $existing = User::factory()->forClient($client)->create([
            'email' => 'mevcut@example.com',
            'google_id' => null,
        ]);

        Socialite::fake('google', $this->fakeGoogleUser('google-456', 'mevcut@example.com'));

        $response = $this->get(route('auth.google.callback'));

        $this->assertAuthenticatedAs($existing->fresh());
        $response->assertRedirect(route('dashboard', absolute: false));

        $this->assertSame(1, User::where('email', 'mevcut@example.com')->count());
        $this->assertSame('google-456', $existing->fresh()->google_id);
    }

    public function test_existing_user_matched_by_google_id_directly(): void
    {
        $client = Client::factory()->create();
        $existing = User::factory()->forClient($client)->create([
            'email' => 'eski-email@example.com',
            'google_id' => 'google-789',
        ]);

        // Google tarafında email değişmiş olsa bile google_id eşleşmesi önce denenmeli.
        Socialite::fake('google', $this->fakeGoogleUser('google-789', 'yeni-email@example.com'));

        $this->get(route('auth.google.callback'));

        $this->assertAuthenticatedAs($existing->fresh());
        $this->assertSame(1, User::count());
    }

    public function test_superadmin_cannot_login_via_google(): void
    {
        User::factory()->superadmin()->create(['email' => 'admin@example.com']);

        Socialite::fake('google', $this->fakeGoogleUser('google-admin', 'admin@example.com'));

        $response = $this->get(route('auth.google.callback'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_superadmin_google_login_rejected_even_if_already_linked(): void
    {
        User::factory()->superadmin()->create([
            'email' => 'admin2@example.com',
            'google_id' => 'google-admin-2',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser('google-admin-2', 'admin2@example.com'));

        $response = $this->get(route('auth.google.callback'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_google_login_with_missing_email_is_rejected(): void
    {
        Socialite::fake('google', $this->fakeGoogleUser('google-no-email', null));

        $response = $this->get(route('auth.google.callback'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $this->assertSame(0, User::count());
    }
}
