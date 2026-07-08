<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kullanıcının kendi işletme profilini ve AI'ya aktarılacak bilgileri
 * girdiği ekran. Paketler artık ayrı bir CRUD ekranında (bkz. Panel\PackageController).
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $client = $request->user()->client;

        return view('panel.profile', compact('client'));
    }

    public function update(Request $request): RedirectResponse
    {
        $client = $request->user()->client;

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'sector' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'ai_tone' => ['nullable', 'in:resmi,samimi,esprili,profesyonel'],
        ]);

        $client->update($validated);

        return redirect()->route('panel.profile.edit')->with('status', 'İşletme profili güncellendi.');
    }
}
