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
    /**
     * embed.js'teki sessionStorage bayrağı (aynı sekme/oturum içindeki
     * tekrar sayımı engeller) atlanırsa/temizlenirse diye ikinci bir
     * savunma katmanı: aynı ziyaretçi (visitor_hash) aynı bot için bu
     * pencere içinde zaten kayıtlıysa yeni bir satır açılmaz.
     */
    private const DEDUP_WINDOW_MINUTES = 30;

    public function store(Request $request): Response
    {
        /** @var Bot $bot */
        $bot = $request->attributes->get('bot');

        $validated = $request->validate([
            'page_url' => ['required', 'string', 'max:2048'],
            'visitor_hash' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['visitor_hash'])) {
            $recentlyTracked = SiteVisit::where('bot_id', $bot->id)
                ->where('visitor_hash', $validated['visitor_hash'])
                ->where('visited_at', '>=', now()->subMinutes(self::DEDUP_WINDOW_MINUTES))
                ->exists();

            if ($recentlyTracked) {
                return response()->noContent();
            }
        }

        SiteVisit::create([
            'bot_id' => $bot->id,
            'page_url' => $validated['page_url'],
            'visited_at' => now(),
            'visitor_hash' => $validated['visitor_hash'] ?? null,
        ]);

        return response()->noContent();
    }
}
