<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Bot;
use App\Models\SiteVisit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * POST /api/v1/track — embed.js yüklendiğinde (widget hiç açılmasa bile)
 * çağrılır, site_visits'e kayıt düşer (Görev 4.3).
 */
class TrackController extends Controller
{
    public function store(Request $request): Response
    {
        /** @var Bot $bot */
        $bot = $request->attributes->get('bot');

        $validated = $request->validate([
            'page_url' => ['required', 'string', 'max:2048'],
        ]);

        SiteVisit::create([
            'bot_id' => $bot->id,
            'page_url' => $validated['page_url'],
            'visited_at' => now(),
        ]);

        return response()->noContent();
    }
}
