<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Bot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/bots/{public_key} — kapalı bubble'ın session açılmadan önce
 * ihtiyaç duyduğu tema/maskot/karşılama bilgisi (bkz. roadmap.md — Faz 3 notu).
 */
class BotController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var Bot $bot */
        $bot = $request->attributes->get('bot');

        return response()->json([
            'name' => $bot->name,
            'theme_color' => $bot->theme_color,
            'welcome_message' => $bot->welcome_message,
            'mascot_image_url' => $bot->mascot_image_url,
            'position' => $bot->position,
            'auto_open_seconds' => $bot->auto_open_seconds,
        ]);
    }
}
