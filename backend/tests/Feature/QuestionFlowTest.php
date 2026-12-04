<?php

namespace Tests\Feature;

use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_editing_flow_creates_a_v1_flow_if_none_exists(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->get(route('bots.flow.edit', $bot));

        $response->assertOk();
        $this->assertDatabaseHas('question_flows', ['bot_id' => $bot->id, 'version' => 1, 'is_active' => true]);
    }

    public function test_user_can_add_a_question_to_the_flow(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->post(route('flows.questions.store', $flow), [
            'question_text' => 'Hangi paketle ilgileniyorsunuz?',
            'type' => 'single_choice',
            'options' => ['Paket A', 'Paket B'],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('questions', [
            'flow_id' => $flow->id,
            'question_text' => 'Hangi paketle ilgileniyorsunuz?',
            'order' => 1,
        ]);
    }

    public function test_reorder_updates_question_order(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $q1 = $flow->questions()->create(['order' => 1, 'question_text' => 'Soru 1', 'type' => 'text']);
        $q2 = $flow->questions()->create(['order' => 2, 'question_text' => 'Soru 2', 'type' => 'text']);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->postJson(route('flows.questions.reorder', $flow), [
            'ordered_ids' => [$q2->id, $q1->id],
        ]);

        $response->assertOk();
        $this->assertSame(1, $q2->fresh()->order);
        $this->assertSame(2, $q1->fresh()->order);
    }

    public function test_flow_preview_shows_branches_default_next_and_broken_links(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $q1 = $flow->questions()->create([
            'order' => 1,
            'question_text' => 'Hangi hizmetle ilgileniyorsunuz?',
            'type' => 'single_choice',
            'options' => ['Web Sitesi', 'Danışmanlık'],
        ]);
        $q2 = $flow->questions()->create(['order' => 2, 'question_text' => 'Bütçeniz nedir?', 'type' => 'text']);
        $q3 = $flow->questions()->create(['order' => 3, 'question_text' => 'E-postanız?', 'type' => 'email']);

        $q1->update(['next_logic' => ['Web Sitesi' => $q3->id, 'Danışmanlık' => 99999]]);

        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->get(route('bots.flow.edit', $bot));

        $response->assertOk();
        $response->assertSee('Akış Önizlemesi');
        // Web Sitesi -> açıkça q3'e atlıyor
        $response->assertSee('E-postanız?');
        // Danışmanlık -> var olmayan bir soruya işaret ediyor
        $response->assertSee('kırık bağlantı');
        // q2'nin next_logic'i yok, sıradaki soruya (q3) düşer
        $response->assertSeeInOrder(['Bütçeniz nedir?', 'sıradaki soru (#3)']);
        // q3 akıştaki son soru
        $response->assertSee('akış burada sona erer');
    }

    public function test_publishing_a_new_version_freezes_the_old_flow_and_duplicates_questions(): void
    {
        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $flowV1 = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);
        $flowV1->questions()->create(['order' => 1, 'question_text' => 'Soru 1', 'type' => 'text']);
        // Yayınlamak için akışta e-posta sorusu zorunlu (bkz. QuestionFlowController::publish).
        $flowV1->questions()->create(['order' => 2, 'question_text' => 'E-posta?', 'type' => 'email']);
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->post(route('bots.flow.publish', $bot));

        $response->assertRedirect(route('bots.flow.edit', $bot));

        $this->assertFalse($flowV1->fresh()->is_active);

        $flowV2 = $bot->questionFlows()->where('is_active', true)->first();
        $this->assertSame(2, $flowV2->version);
        $this->assertCount(2, $flowV2->questions);
        $this->assertSame('Soru 1', $flowV2->questions->sortBy('order')->first()->question_text);

        // v1'in kendi sorusu hâlâ duruyor (silinmedi), böylece ona pinlenmiş
        // eski chat_sessions kayıtları etkilenmez.
        $this->assertCount(2, $flowV1->fresh()->questions);
    }
}
