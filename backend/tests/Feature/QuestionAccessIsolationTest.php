<?php

namespace Tests\Feature;

use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Question ve QuestionFlow modellerinin (Bot/Client'ın aksine)
 * BelongsToClient global scope'u yok — bu route'larda koruma
 * controller'daki `abort_unless($flow->bot, 404)` + `$this->authorize('update', $flow->bot)`
 * çağrılarına dayanıyor (bkz. güvenlik denetimi L1). $flow->bot, Bot'un
 * global scope'u yüzünden başka bir client'ın flow'u için null döndüğünden,
 * cross-tenant erişim policy'ye hiç ulaşmadan 404 ile reddediliyor —
 * bots.flow.edit/publish route'larındaki (doğrudan {bot} bind eden) 404
 * davranışıyla tutarlı.
 */
class QuestionAccessIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_store_a_question_into_another_users_flow(): void
    {
        $ownClient = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($ownClient)->create();

        $otherClient = Client::factory()->onboarded()->create();
        $otherBot = Bot::factory()->for($otherClient)->create();
        $otherFlow = $otherBot->questionFlows()->create(['version' => 1, 'is_active' => true]);

        $response = $this->actingAs($user)->post(route('flows.questions.store', $otherFlow), [
            'question_text' => 'Sızma denemesi?',
            'type' => 'text',
        ]);

        $response->assertNotFound();
        $this->assertDatabaseMissing('questions', ['flow_id' => $otherFlow->id]);
    }

    public function test_user_cannot_update_a_question_belonging_to_another_users_flow(): void
    {
        $ownClient = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($ownClient)->create();

        $otherClient = Client::factory()->onboarded()->create();
        $otherBot = Bot::factory()->for($otherClient)->create();
        $otherFlow = $otherBot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $otherQuestion = $otherFlow->questions()->create(['order' => 1, 'question_text' => 'Orijinal soru', 'type' => 'text']);

        $response = $this->actingAs($user)->patch(route('questions.update', $otherQuestion), [
            'question_text' => 'Ele geçirilmiş soru',
            'type' => 'text',
        ]);

        $response->assertNotFound();
        $this->assertSame('Orijinal soru', $otherQuestion->fresh()->question_text);
    }

    public function test_user_cannot_delete_a_question_belonging_to_another_users_flow(): void
    {
        $ownClient = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($ownClient)->create();

        $otherClient = Client::factory()->onboarded()->create();
        $otherBot = Bot::factory()->for($otherClient)->create();
        $otherFlow = $otherBot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $otherQuestion = $otherFlow->questions()->create(['order' => 1, 'question_text' => 'Soru', 'type' => 'text']);

        $response = $this->actingAs($user)->delete(route('questions.destroy', $otherQuestion));

        $response->assertNotFound();
        $this->assertDatabaseHas('questions', ['id' => $otherQuestion->id]);
    }

    public function test_user_cannot_reorder_questions_in_another_users_flow(): void
    {
        $ownClient = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($ownClient)->create();

        $otherClient = Client::factory()->onboarded()->create();
        $otherBot = Bot::factory()->for($otherClient)->create();
        $otherFlow = $otherBot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $q1 = $otherFlow->questions()->create(['order' => 1, 'question_text' => 'Soru 1', 'type' => 'text']);
        $q2 = $otherFlow->questions()->create(['order' => 2, 'question_text' => 'Soru 2', 'type' => 'text']);

        $response = $this->actingAs($user)->postJson(route('flows.questions.reorder', $otherFlow), [
            'ordered_ids' => [$q2->id, $q1->id],
        ]);

        $response->assertNotFound();
        $this->assertSame(1, $q1->fresh()->order);
        $this->assertSame(2, $q2->fresh()->order);
    }

    public function test_user_cannot_view_or_publish_another_users_flow(): void
    {
        $ownClient = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($ownClient)->create();

        $otherClient = Client::factory()->onboarded()->create();
        $otherBot = Bot::factory()->for($otherClient)->create();

        // Bot'un BelongsToClient global scope'u yüzünden route model binding
        // otherBot'u bu kullanıcı için hiç bulamaz (403 değil 404 döner —
        // bkz. BotManagementTest'teki aynı davranış).
        $this->actingAs($user)->get(route('bots.flow.edit', $otherBot))->assertNotFound();
        $this->actingAs($user)->post(route('bots.flow.publish', $otherBot))->assertNotFound();
    }

    public function test_superadmin_can_manage_questions_of_any_users_flow(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $question = $flow->questions()->create(['order' => 1, 'question_text' => 'Soru', 'type' => 'text']);

        $this->actingAs($superadmin)->patch(route('questions.update', $question), [
            'question_text' => 'Güncellendi',
            'type' => 'text',
        ])->assertRedirect();

        $this->assertSame('Güncellendi', $question->fresh()->question_text);

        $this->actingAs($superadmin)->post(route('bots.flow.publish', $bot))->assertRedirect();
    }
}
