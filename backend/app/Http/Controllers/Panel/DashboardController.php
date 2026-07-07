<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Services\FunnelReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, FunnelReportService $reports): View
    {
        $bot = $request->user()->client->bots()->first();

        $recentOffers = $bot
            ? Offer::whereHas('chatSession', fn ($q) => $q->where('bot_id', $bot->id))
                ->with('chatSession')
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        $monthSummary = null;
        $offersSentThisMonth = 0;

        if ($bot) {
            $from = now()->startOfMonth();
            $to = now()->endOfMonth();

            $monthSummary = $reports->summaryForBots([$bot->id], $from, $to);

            $offersSentThisMonth = Offer::whereHas('chatSession', fn ($q) => $q->where('bot_id', $bot->id))
                ->where('email_status', 'sent')
                ->whereBetween('sent_at', [$from, $to])
                ->count();
        }

        return view('panel.dashboard', [
            'bot' => $bot,
            'recentOffers' => $recentOffers,
            'monthSummary' => $monthSummary,
            'offersSentThisMonth' => $offersSentThisMonth,
        ]);
    }
}
