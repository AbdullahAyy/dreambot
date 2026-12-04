<?php

namespace App\Services;

use App\Models\Offer;
use Illuminate\Support\Carbon;

/**
 * Faz 2.7: superadmin dashboard'undaki Claude maliyet kartı. Teklif
 * üretiminin offers tablosuna yazılan maliyetini (ai_cost_usd) toplar.
 * Akış editöründeki "AI önerisi" ve şablon üretimi çağrıları burada yok
 * (teklife bağlı değiller).
 */
class AiCostReportService
{
    /**
     * @return array{today_usd: float, today_offers: int, month_usd: float, month_offers: int, month_avg_usd: float|null, month_input_tokens: int, month_output_tokens: int}
     */
    public function summary(?Carbon $now = null): array
    {
        $now ??= now();

        $today = $this->totals($now->copy()->startOfDay(), $now);
        $month = $this->totals($now->copy()->startOfMonth(), $now);

        return [
            'today_usd' => $today['cost'],
            'today_offers' => $today['offers'],
            'month_usd' => $month['cost'],
            'month_offers' => $month['offers'],
            'month_avg_usd' => $month['offers'] > 0 ? round($month['cost'] / $month['offers'], 4) : null,
            'month_input_tokens' => $month['input'],
            'month_output_tokens' => $month['output'],
        ];
    }

    /** @return array{cost: float, offers: int, input: int, output: int} */
    private function totals(Carbon $from, Carbon $to): array
    {
        $row = Offer::query()
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('ai_model')
            ->selectRaw('COUNT(*) as offers, COALESCE(SUM(ai_cost_usd), 0) as cost, COALESCE(SUM(ai_input_tokens), 0) as input_tokens, COALESCE(SUM(ai_output_tokens), 0) as output_tokens')
            ->toBase()
            ->first();

        return [
            'cost' => round((float) $row->cost, 4),
            'offers' => (int) $row->offers,
            'input' => (int) $row->input_tokens,
            'output' => (int) $row->output_tokens,
        ];
    }
}
