<?php

namespace Tests\Feature;

use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * yol-haritasi.md Faz 1.1: superadmin için 2FA zorunlu.
 */
class SuperadminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_without_2fa_is_sent_to_2fa_setup(): void
    {
        $admin = User::factory()->superadmin()->withoutTwoFactor()->create();

        $this->actingAs($admin)->get(route('superadmin.dashboard'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'two-factor-required');

        // Superadmin'in eriştiği ortak bot ekranları da korunuyor.
        $bot = Bot::factory()->for(Client::factory()->onboarded())->create();
        $this->actingAs($admin)->get(route('bots.edit', $bot))
            ->assertRedirect(route('profile.edit'));
    }

    public function test_superadmin_without_2fa_can_still_reach_profile_to_enable_it(): void
    {
        $admin = User::factory()->superadmin()->withoutTwoFactor()->create();

        $this->actingAs($admin)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(route('two-factor.enable'));
    }

    public function test_superadmin_with_2fa_can_use_the_admin_panel(): void
    {
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)->get(route('superadmin.dashboard'))->assertOk();
    }

    public function test_regular_users_are_not_forced_to_enable_2fa(): void
    {
        $user = User::factory()->forClient(Client::factory()->onboarded()->create())->create();

        $this->actingAs($user)->get(route('panel.dashboard'))->assertOk();
    }
}
