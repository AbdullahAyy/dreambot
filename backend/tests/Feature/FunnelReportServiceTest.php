<?php

namespace Tests\Feature;

use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\ChatSessionAnswer;
use App\Models\ChatSessionEvent;
use App\Models\Client;
use App\Models\Question;
use App\Models\QuestionFlow;
use App\Models\SiteVisit;
use App\Services\FunnelReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FunnelReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private FunnelReportService $reports;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reports = app(FunnelReportService::class);
    }

    public function test_summary_for_bots_aggregates_visits_and_session_statuses(): void
    {
        $bot = Bot::factory()->create();
        $from = Carbon::parse('2026-01-01');
        $to = Carbon::parse('2026-01-31');

        SiteVisit::factory()->for($bot)->count(3)->create(['visited_at' => Carbon::parse('2026-01-05')]);

        ChatSession::factory()->for($bot)->completed()->count(2)->create(['started_at' => Carbon::parse('2026-01-10')]);
        ChatSession::factory()->for($bot)->abandoned()->create(['started_at' => Carbon::parse('2026-01-10')]);
        ChatSession::factory()->for($bot)->create(['started_at' => Carbon::parse('2026-01-10')]);

        // Bu aralığın dışında kalan bir oturum sayıma girmemeli.
        ChatSession::factory()->for($bot)->completed()->create(['started_at' => Carbon::parse('2026-02-15')]);

        $summary = $this->reports->summaryForBots([$bot->id], $from, $to);

        $this->assertSame(3, $summary['site_visits']);
        $this->assertSame(4, $summary['widget_opened']);
        $this->assertSame(2, $summary['completed']);
        $this->assertSame(1, $summary['abandoned']);
        $this->assertSame(1, $summary['in_progress']);
        $this->assertSame(50.0, $summary['completion_rate']);
    }

    public function test_summary_for_bots_combines_multiple_bots_of_same_client(): void
    {
        $botA = Bot::factory()->create();
        $botB = Bot::factory()->create();
        $from = Carbon::parse('2026-01-01');
        $to = Carbon::parse('2026-01-31');

        ChatSession::factory()->for($botA)->completed()->create(['started_at' => Carbon::parse('2026-01-10')]);
        ChatSession::factory()->for($botB)->completed()->create(['started_at' => Carbon::parse('2026-01-10')]);

        $summary = $this->reports->summaryForBots([$botA->id, $botB->id], $from, $to);

        $this->assertSame(2, $summary['widget_opened']);
        $this->assertSame(2, $summary['completed']);
    }

    public function test_question_funnel_reports_reached_answered_and_dropped_per_question(): void
    {
        $bot = Bot::factory()->create();
        $flow = QuestionFlow::factory()->for($bot)->create();
        $from = Carbon::parse('2026-01-01');
        $to = Carbon::parse('2026-01-31');

        $q1 = Question::factory()->for($flow, 'flow')->create(['order' => 1]);
        $q2 = Question::factory()->for($flow, 'flow')->create(['order' => 2]);

        // Q1: 3 kişi gördü, 2'si cevapladı, 1'i tam burada terk etti.
        $viewedQ1Sessions = ChatSession::factory()->for($bot)->count(3)->create(['started_at' => Carbon::parse('2026-01-05')]);
        foreach ($viewedQ1Sessions as $session) {
            ChatSessionEvent::factory()->for($session, 'chatSession')->create([
                'event_type' => 'question_viewed',
                'meta' => ['question_id' => $q1->id],
                'created_at' => Carbon::parse('2026-01-05'),
            ]);
        }

        foreach ($viewedQ1Sessions->take(2) as $session) {
            ChatSessionAnswer::factory()->for($session, 'chatSession')->for($q1)->create(['answered_at' => Carbon::parse('2026-01-05')]);
        }

        $droppedSession = $viewedQ1Sessions->last();
        $droppedSession->update(['status' => 'abandoned', 'last_question_id' => $q1->id]);

        $funnel = $this->reports->questionFunnel($flow, $from, $to);

        $q1Row = $funnel->firstWhere('question_id', $q1->id);
        $this->assertSame(3, $q1Row['reached']);
        $this->assertSame(2, $q1Row['answered']);
        $this->assertSame(1, $q1Row['dropped']);
        $this->assertSame(33.3, $q1Row['drop_rate']);

        $q2Row = $funnel->firstWhere('question_id', $q2->id);
        $this->assertSame(0, $q2Row['reached']);
        $this->assertNull($q2Row['drop_rate']);
    }

    public function test_answer_distribution_tallies_single_and_multi_choice_answers(): void
    {
        $flow = QuestionFlow::factory()->create();
        $from = Carbon::parse('2026-01-01');
        $to = Carbon::parse('2026-01-31');

        $singleChoice = Question::factory()->for($flow, 'flow')->singleChoice(['A', 'B'])->create();

        ChatSessionAnswer::factory()->for($singleChoice)->count(3)->create(['answer_value' => 'A', 'answered_at' => Carbon::parse('2026-01-05')]);
        ChatSessionAnswer::factory()->for($singleChoice)->count(2)->create(['answer_value' => 'B', 'answered_at' => Carbon::parse('2026-01-05')]);

        $distribution = $this->reports->answerDistribution($singleChoice, $from, $to);

        $this->assertSame(3, $distribution['A']);
        $this->assertSame(2, $distribution['B']);

        $multiChoice = Question::factory()->for($flow, 'flow')->multiChoice(['X', 'Y', 'Z'])->create();

        ChatSessionAnswer::factory()->for($multiChoice)->create(['answer_value' => json_encode(['X', 'Y']), 'answered_at' => Carbon::parse('2026-01-05')]);
        ChatSessionAnswer::factory()->for($multiChoice)->create(['answer_value' => json_encode(['X']), 'answered_at' => Carbon::parse('2026-01-05')]);

        $multiDistribution = $this->reports->answerDistribution($multiChoice, $from, $to);

        $this->assertSame(2, $multiDistribution['X']);
        $this->assertSame(1, $multiDistribution['Y']);
        $this->assertSame(0, $multiDistribution['Z']);
    }

    public function test_answer_distribution_is_empty_for_non_choice_questions(): void
    {
        $textQuestion = Question::factory()->create(['type' => 'text']);

        $distribution = $this->reports->answerDistribution($textQuestion, Carbon::parse('2026-01-01'), Carbon::parse('2026-01-31'));

        $this->assertTrue($distribution->isEmpty());
    }

    /**
     * Regresyon: `topClients()` ham Client modellerini cache'lerse, aynı
     * `database` cache driver + NUL-byte sorunu (bkz. SiteSettingTest'teki
     * eşdeğer test) sonraki okumada __PHP_Incomplete_Class'a yol açar ve
     * superadmin dashboard'u 500'ler. Diğer testler `CACHE_STORE=array`
     * kullandığından bunu yakalamaz — gerçek `database` driver'ını zorluyoruz.
     */
    public function test_top_clients_survives_a_real_database_cache_round_trip(): void
    {
        config(['cache.default' => 'database']);

        $client = Client::factory()->create(['company_name' => 'Test Hesabı']);
        $bot = Bot::factory()->for($client)->create();
        ChatSession::factory()->for($bot)->create(['started_at' => Carbon::parse('2026-01-10')]);

        $from = Carbon::parse('2026-01-01');
        $to = Carbon::parse('2026-01-31');

        $first = $this->reports->topClients(5, $from, $to);
        $second = $this->reports->topClients(5, $from, $to);

        $this->assertSame($first->pluck('id')->all(), $second->pluck('id')->all());
        $found = $second->firstWhere('id', $client->id);
        $this->assertNotNull($found);
        $this->assertSame('Test Hesabı', $found->company_name);
        $this->assertSame(1, $found->sessions_count);
        $this->assertTrue($found->exists);
    }
}
