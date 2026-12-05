<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Bot;
use App\Models\Translation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/bots/{public_key} — kapalı bubble'ın session açılmadan önce
 * ihtiyaç duyduğu tema/maskot/karşılama bilgisi (bkz. docs/archive/roadmap.md — Faz 3 notu).
 */
class BotController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var Bot $bot */
        $bot = $request->attributes->get('bot');

        // Ziyaretçinin tarayıcı dili widget tarafında tespit edilip burada
        // ?locale= olarak gönderiliyor — tr dışında her şey en'e düşer (bkz.
        // superadmin "Çeviriler" ekranı).
        $locale = $request->query('locale') === 'en' ? 'en' : 'tr';

        // Platform geneli (superadmin) metinlerin üzerine, bu bot'a özel
        // doldurulmuş anahtarlar (bkz. WidgetTextController) yazılır — boş
        // bırakılan anahtarlar platform varsayılanında kalır.
        $strings = Translation::map($locale);
        if (! empty($bot->widget_strings)) {
            $strings = array_replace($strings, array_filter($bot->widget_strings, fn ($value) => filled($value)));
        }

        return response()->json([
            'name' => $bot->name,
            'theme_color' => $bot->theme_color,
            'widget_theme' => $bot->widget_theme,
            'widget_bg_color' => $bot->widget_bg_color,
            'widget_font' => $bot->widget_font,
            'welcome_message' => $bot->welcome_message,
            'mascot_image_url' => $bot->mascot_image_url,
            'position' => $bot->position,
            'auto_open_seconds' => $bot->auto_open_seconds,
            'locale' => $locale,
            'strings' => $strings,
            // "Powered by" satırı (bkz. config/product.php).
            'product_name' => config('product.name'),
        ]);
    }
}
