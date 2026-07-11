<?php

namespace App\Http\Controllers;

use App\Models\Bot;
use App\Models\Translation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Chat bubble/panelin sabit arayüz metinlerini (buton, placeholder, durum
 * ekranı yazıları) bot bazında özelleştirme ekranı — superadmin'in
 * "Çeviriler" ekranındaki platform genelindeki değerlerin (bkz.
 * Translation modeli) üzerine, sadece bu bot için yazılır. Boş bırakılan
 * bir alan platform varsayılanını kullanmaya devam eder (bkz.
 * Api\V1\BotController::show).
 */
class WidgetTextController extends Controller
{
    public function edit(Bot $bot): View
    {
        $this->authorize('update', $bot);

        abort_unless($bot->client->hasFeature('widget_text_customize'), 403, 'Bu özellik mevcut planınızda yer almıyor.');

        $translations = Translation::orderBy('key')->get();

        return view('bots.widget-texts', compact('bot', 'translations'));
    }

    public function update(Request $request, Bot $bot): RedirectResponse
    {
        $this->authorize('update', $bot);

        abort_unless($bot->client->hasFeature('widget_text_customize'), 403, 'Bu özellik mevcut planınızda yer almıyor.');

        $keys = Translation::pluck('key');

        $validated = $request->validate([
            'strings' => ['nullable', 'array'],
            'strings.*' => ['nullable', 'string', 'max:1000'],
        ]);

        // Sadece bilinen (Translation tablosunda gerçekten var olan)
        // anahtarlar ve dolu değerler saklanır — bilinmeyen bir anahtar
        // widget'ta hiç kullanılmaz, boş bir değer platform varsayılanını
        // ezmemesi için hiç kaydedilmez.
        $strings = collect($validated['strings'] ?? [])
            ->only($keys)
            ->filter(fn ($value) => filled($value))
            ->all();

        $bot->update(['widget_strings' => $strings ?: null]);

        return redirect()->route('bots.widget-texts.edit', $bot)->with('status', 'Metinler güncellendi.');
    }
}
