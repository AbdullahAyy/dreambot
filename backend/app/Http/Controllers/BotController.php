<?php

namespace App\Http\Controllers;

use App\Models\Bot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BotController extends Controller
{
    /**
     * Bot ayarları: kullanıcı kendi bot'una, superadmin her bot'a erişebilir
     * — yetki BotPolicy üzerinden kontrol edilir.
     */
    public function edit(Bot $bot): View
    {
        $this->authorize('update', $bot);

        return view('bots.edit', compact('bot'));
    }

    public function update(Request $request, Bot $bot): RedirectResponse
    {
        $this->authorize('update', $bot);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'theme_color' => ['nullable', 'string', 'max:7'],
            'welcome_message' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'mascot_image' => ['nullable', 'image', 'max:2048'],
            'mascot_choice' => ['nullable', 'string', Rule::in(Bot::MASCOT_PRESETS)],
            'position' => ['required', 'string', Rule::in(Bot::POSITIONS)],
            'auto_open_seconds' => ['nullable', 'integer', 'min:0', 'max:120'],
            'email_signature' => ['nullable', 'string', 'max:2000'],
            'email_reply_to' => ['nullable', 'email', 'max:255'],
        ]);

        // Yüklenen dosya/hazır maskot seçimi bu iki alanla ayrıca ele alınır,
        // ham UploadedFile nesnesinin update()'e sızmaması için validated'dan çıkarılır.
        unset($validated['mascot_image'], $validated['mascot_choice']);

        if ($request->boolean('remove_mascot')) {
            $this->forgetUploadedMascot($bot);
            $validated['mascot_image'] = null;
        } elseif ($request->hasFile('mascot_image')) {
            $this->forgetUploadedMascot($bot);
            $validated['mascot_image'] = $request->file('mascot_image')->store('mascots', 'public');
        } elseif ($request->filled('mascot_choice')) {
            $this->forgetUploadedMascot($bot);
            $validated['mascot_image'] = 'preset:'.$request->string('mascot_choice');
        }

        $validated['is_active'] = $request->boolean('is_active');

        $bot->update($validated);

        return redirect()->route('bots.edit', $bot)->with('status', 'Bot ayarları güncellendi.');
    }

    /**
     * Bot'un önceden yüklediği özel bir maskot dosyası varsa siler
     * (hazır maskotlar dosya sisteminde değil, public asset olarak durur).
     */
    private function forgetUploadedMascot(Bot $bot): void
    {
        if ($bot->mascot_image && ! str_starts_with($bot->mascot_image, 'preset:')) {
            Storage::disk('public')->delete($bot->mascot_image);
        }
    }
}
