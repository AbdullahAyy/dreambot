<?php

namespace App\Http\Controllers\Panel;

use App\Exports\ReportSummaryExport;
use App\Http\Controllers\Concerns\ResolvesReportDateRange;
use App\Http\Controllers\Controller;
use App\Services\FunnelReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kullanıcının kendi bot'unun huni metriklerini, soru bazlı bırakma
 * oranlarını ve cevap dağılımlarını gördüğü rapor sayfası (Faz 7).
 */
class ReportController extends Controller
{
    use ResolvesReportDateRange;

    public function index(Request $request, FunnelReportService $reports): View
    {
        abort_unless($request->user()->client->hasFeature('reports_access'), 403, 'Raporlar ekranı mevcut planınızda yer almıyor.');

        return view('panel.reports.index', $this->resolveReportData($request, $reports));
    }

    public function exportPdf(Request $request, FunnelReportService $reports): Response
    {
        abort_unless($request->user()->client->hasFeature('export_pdf'), 403, 'PDF dışa aktarma mevcut planınızda yer almıyor.');

        $data = $this->resolveReportData($request, $reports);

        abort_unless($data['bot'], 404);

        return Pdf::loadView('panel.reports.pdf', $data)->download('rapor.pdf');
    }

    public function exportExcel(Request $request, FunnelReportService $reports): StreamedResponse
    {
        abort_unless($request->user()->client->hasFeature('export_excel'), 403, 'Excel dışa aktarma mevcut planınızda yer almıyor.');

        $data = $this->resolveReportData($request, $reports);

        abort_unless($data['bot'], 404);

        $writer = new Xlsx((new ReportSummaryExport($data['questionFunnel']))->toSpreadsheet());

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'rapor.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function resolveReportData(Request $request, FunnelReportService $reports): array
    {
        [$from, $to] = $this->resolveDateRange($request);

        $bot = $request->user()->client->bots()->first();

        if (! $bot) {
            return [
                'bot' => null,
                'summary' => null,
                'questionFunnel' => collect(),
                'answerDistributions' => collect(),
                'from' => $from,
                'to' => $to,
            ];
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

        return [
            'bot' => $bot,
            'summary' => $summary,
            'questionFunnel' => $questionFunnel,
            'answerDistributions' => $answerDistributions,
            'from' => $from,
            'to' => $to,
        ];
    }
}
