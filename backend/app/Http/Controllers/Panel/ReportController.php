<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Concerns\ResolvesReportDateRange;
use App\Http\Controllers\Controller;
use App\Services\FunnelReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kullanıcının kendi bot'unun huni metriklerini, soru bazlı bırakma
 * oranlarını ve cevap dağılımlarını gördüğü rapor sayfası (Faz 7).
 */
class ReportController extends Controller
{
    use ResolvesReportDateRange;

    public function index(Request $request, FunnelReportService $reports): View
    {
        [$from, $to] = $this->resolveDateRange($request);

        $bot = $request->user()->client->bots()->first();

        if (! $bot) {
            return view('panel.reports.index', [
                'bot' => null,
                'summary' => null,
                'questionFunnel' => collect(),
                'answerDistributions' => collect(),
                'from' => $from,
                'to' => $to,
            ]);
        }

        $summary = $reports->summaryForBots([$bot->id], $from, $to);
        $flow = $bot->active_flow;
        $questionFunnel = $flow ? $reports->questionFunnel($flow, $from, $to) : collect();

        $answerDistributions = $flow
            ? $flow->questions
                ->filter(fn ($question) => in_array($question->type, ['single_choice', 'multi_choice'], true))
                ->map(fn ($question) => [
                    'question' => $question,
                    'distribution' => $reports->answerDistribution($question, $from, $to),
                ])
                ->values()
            : collect();

        return view('panel.reports.index', [
            'bot' => $bot,
            'summary' => $summary,
            'questionFunnel' => $questionFunnel,
            'answerDistributions' => $answerDistributions,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
