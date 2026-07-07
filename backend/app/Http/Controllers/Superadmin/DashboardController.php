<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Concerns\ResolvesReportDateRange;
use App\Http\Controllers\Controller;
use App\Services\FunnelReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesReportDateRange;

    public function index(Request $request, FunnelReportService $reports): View
    {
        [$from, $to] = $this->resolveDateRange($request);

        return view('superadmin.dashboard', [
            'summary' => $reports->platformSummary($from, $to),
            'trend' => $reports->dailySessionTrend($from, $to),
            'topClients' => $reports->topClients(5, $from, $to),
            'from' => $from,
            'to' => $to,
        ]);
    }
}
