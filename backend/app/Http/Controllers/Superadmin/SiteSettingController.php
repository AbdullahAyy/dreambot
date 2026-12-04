<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function edit(): View
    {
        $settings = SiteSetting::current();

        return view('superadmin.settings.edit', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = SiteSetting::current();

        $validated = $request->validate([
            'site_name' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'favicon' => ['nullable', 'image', 'max:512'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'og_image' => ['nullable', 'image', 'max:4096'],
        ]);

        unset($validated['favicon'], $validated['logo'], $validated['og_image']);

        foreach (['favicon', 'logo', 'og_image'] as $field) {
            if ($request->boolean("remove_{$field}")) {
                $this->forgetUploadedAsset($settings, $field);
                $validated[$field] = null;
            } elseif ($request->hasFile($field)) {
                $this->forgetUploadedAsset($settings, $field);
                $validated[$field] = $request->file($field)->store('site', FileStorage::mediaDiskName());
            }
        }

        $settings->update($validated);
        SiteSetting::forgetCache();

        return redirect()->route('superadmin.settings.edit')->with('status', 'Site ayarları güncellendi.');
    }

    private function forgetUploadedAsset(SiteSetting $settings, string $field): void
    {
        if ($settings->{$field}) {
            FileStorage::media()->delete($settings->{$field});
        }
    }
}
