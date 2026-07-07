<?php

namespace App\Http\Controllers;

use App\Models\Bot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        ]);

        if ($request->hasFile('mascot_image')) {
            if ($bot->mascot_image) {
                Storage::disk('public')->delete($bot->mascot_image);
            }

            $validated['mascot_image'] = $request->file('mascot_image')->store('mascots', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active');

        $bot->update($validated);

        return redirect()->route('bots.edit', $bot)->with('status', 'Bot ayarları güncellendi.');
    }
}
