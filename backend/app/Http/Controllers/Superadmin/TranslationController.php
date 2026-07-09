<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Translation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TranslationController extends Controller
{
    public function index(): View
    {
        $translations = Translation::orderBy('key')->get();

        return view('superadmin.translations.index', compact('translations'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'translations' => ['required', 'array'],
            'translations.*.tr' => ['required', 'string'],
            'translations.*.en' => ['nullable', 'string'],
        ]);

        foreach ($validated['translations'] as $id => $fields) {
            Translation::whereKey($id)->update([
                'tr' => $fields['tr'],
                'en' => $fields['en'] ?: null,
            ]);
        }

        Translation::forgetCache();

        return redirect()->route('superadmin.translations.index')->with('status', 'Çeviriler güncellendi.');
    }
}
