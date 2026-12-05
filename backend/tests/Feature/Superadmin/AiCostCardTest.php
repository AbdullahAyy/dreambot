<?php

namespace Tests\Feature\Superadmin;

use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\Offer;
use App\Models\User;
use App\Services\AiCostReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Faz 2.7: superadmin dashboard'undaki günlük / aylık Claude maliyet kartı.
 */
class AiCostCardTest extends TestCase
{
    use RefreshDatabase;

    private function offerAt(string $createdAt, ?string $cost, int $input = 100, int $output = 50, ?string $model = 'claude-sonnet-5-5'): void
    {
        $session = ChatSession::factory()->for(Bot::factory())->create();

        $offer = Offer::create([
            'chat_session_id' => $session->id,
            'ai_model' => $model,
            'ai_input_tokens' => $input,
            'ai_output_tokens' => $output,
            'ai_cost_usd' => $cost,
            'email_status' => 'sent',
        ]);
        $offer->forceFill(['created_at' => Carbon::parse($createdAt)])->save();
    }

    public function test_summary_splits_today_and_month_to_date(): void
    {
        $now = Carbon::parse('2026-12-15 14:00:00');

        $this->offerAt('2026-12-15 09:00:00', '0.010000');
        $this->offerAt('2026-12-15 13:00:00', '0.020000');
        $this->offerAt('2026-12-02 10:00:00', '0.030000');
        $this->offerAt('2026-11-30 23:00:00', '5.000000'); // geçen ay
        $this->offerAt('2026-12-15 10:00:00', null, 0, 0, null); // AI kaydı olmayan eski teklif

        $summary = app(AiCostReportService::class)->summary($now);

        $this->assertSame(0.03, $summary['today_usd']);
        $this->assertSame(2, $summary['today_offers']);
        $this->assertSame(0.06, $summary['month_usd']);
        $this->assertSame(3, $summary['month_offers']);
        $this->assertSame(0.02, $summary['month_avg_usd']);
        $this->assertSame(300, $summary['month_input_tokens']);
    }

    public function test_dashboard_shows_the_cost_card(): void
    {
        $this->offerAt(now()->toDateTimeString(), '1.234500');

        $this->actingAs(User::factory()->superadmin()->create())
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('Claude Maliyeti')
            ->assertSee('$1.23');
    }
}
