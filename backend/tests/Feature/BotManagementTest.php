<?php

namespace Tests\Feature;

use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BotManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_their_own_bot_settings(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('bots.update', $bot), [
            'name' => 'Güncellenmiş Bot',
            'theme_color' => '#ff0000',
            'welcome_message' => 'Merhaba!',
            'is_active' => '1',
            'position' => 'bottom-right',
        ]);

        $response->assertRedirect(route('bots.edit', $bot));
        $this->assertSame('Güncellenmiş Bot', $bot->fresh()->name);
        $this->assertSame('#ff0000', $bot->fresh()->theme_color);
    }

    public function test_user_can_customize_widget_position_and_auto_open_delay(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('bots.update', $bot), [
            'name' => $bot->name,
            'theme_color' => $bot->theme_color,
            'welcome_message' => $bot->welcome_message,
            'is_active' => '1',
            'position' => 'bottom-left',
            'auto_open_seconds' => '10',
        ]);

        $response->assertRedirect(route('bots.edit', $bot));
        $this->assertSame('bottom-left', $bot->fresh()->position);
        $this->assertSame(10, $bot->fresh()->auto_open_seconds);
    }

    public function test_user_can_set_email_signature_and_reply_to(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('bots.update', $bot), [
            'name' => $bot->name,
            'theme_color' => $bot->theme_color,
            'welcome_message' => $bot->welcome_message,
            'is_active' => '1',
            'position' => 'bottom-right',
            'email_signature' => "Saygılarımızla,\nDijital Ajans Ekibi",
            'email_reply_to' => 'teklifler@ajans.test',
        ]);

        $response->assertRedirect(route('bots.edit', $bot));
        $this->assertSame("Saygılarımızla,\nDijital Ajans Ekibi", $bot->fresh()->email_signature);
        $this->assertSame('teklifler@ajans.test', $bot->fresh()->email_reply_to);
    }

    public function test_invalid_email_reply_to_is_rejected(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('bots.update', $bot), [
            'name' => $bot->name,
            'theme_color' => $bot->theme_color,
            'welcome_message' => $bot->welcome_message,
            'is_active' => '1',
            'position' => 'bottom-right',
            'email_reply_to' => 'bu-bir-email-degil',
        ]);

        $response->assertSessionHasErrors('email_reply_to');
    }

    public function test_invalid_widget_position_is_rejected(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('bots.update', $bot), [
            'name' => $bot->name,
            'theme_color' => $bot->theme_color,
            'welcome_message' => $bot->welcome_message,
            'is_active' => '1',
            'position' => 'top-center',
        ]);

        $response->assertSessionHasErrors('position');
    }

    public function test_user_cannot_update_another_users_bot(): void
    {
        $clientA = Client::factory()->onboarded()->create();
        $clientB = Client::factory()->onboarded()->create();
        $botB = Bot::factory()->for($clientB)->create();
        $userA = User::factory()->forClient($clientA)->create();

        // Bot'un BelongsToClient global scope'u yüzünden route model binding
        // botB'yi userA için hiç bulamaz (403 değil 404 döner).
        $response = $this->actingAs($userA)->get(route('bots.edit', $botB));

        $response->assertNotFound();
    }

    public function test_superadmin_can_update_any_bot(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->patch(route('bots.update', $bot), [
            'name' => 'Süperadmin Güncellemesi',
            'theme_color' => '#00ff00',
            'welcome_message' => 'Merhaba!',
            'is_active' => '1',
            'position' => 'bottom-right',
        ]);

        $response->assertRedirect(route('bots.edit', $bot));
        $this->assertSame('Süperadmin Güncellemesi', $bot->fresh()->name);
    }

    public function test_toggle_active_turns_bot_on_when_it_has_a_question(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create(['is_active' => false]);
        $flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $flow->questions()->create(['order' => 1, 'question_text' => 'Soru 1', 'type' => 'text']);
        // Aktivasyon için akışta e-posta sorusu zorunlu (bkz. Bot::isReadyForActivation).
        $flow->questions()->create(['order' => 2, 'question_text' => 'E-posta?', 'type' => 'email']);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patchJson(route('bots.toggle-active', $bot));

        $response->assertOk()->assertJson(['is_active' => true]);
        $this->assertTrue($bot->fresh()->is_active);
    }

    public function test_toggle_active_is_blocked_when_bot_has_no_questions(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create(['is_active' => false]);
        $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patchJson(route('bots.toggle-active', $bot));

        $response->assertStatus(422)->assertJsonStructure(['message']);
        $this->assertFalse($bot->fresh()->is_active);
    }

    public function test_toggle_active_can_always_turn_a_bot_off(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create(['is_active' => true]);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patchJson(route('bots.toggle-active', $bot));

        $response->assertOk()->assertJson(['is_active' => false]);
        $this->assertFalse($bot->fresh()->is_active);
    }

    /**
     * Superadmin, ödemesini yapmayan/geciktiren bir müşterinin bot'unu
     * (kendi hesabı olmasa bile) Superadmin > Hesaplar ekranındaki hızlı
     * aç/kapat anahtarıyla kapatabilmeli — bkz. Superadmin\AccountController.
     */
    public function test_superadmin_can_turn_off_another_clients_bot(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create(['is_active' => true]);
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->patchJson(route('bots.toggle-active', $bot));

        $response->assertOk()->assertJson(['is_active' => false]);
        $this->assertFalse($bot->fresh()->is_active);
    }

    public function test_activating_via_the_settings_form_is_blocked_without_questions(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create(['is_active' => false]);
        $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->patch(route('bots.update', $bot), [
            'name' => $bot->name,
            'theme_color' => $bot->theme_color,
            'welcome_message' => $bot->welcome_message,
            'is_active' => '1',
            'position' => 'bottom-right',
        ]);

        $response->assertSessionHasErrors('is_active');
        $this->assertFalse($bot->fresh()->is_active);
    }
}
