<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\IntegrationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class IntegrationSettingController extends Controller
{
    public function edit(): View
    {
        $settings = IntegrationSetting::current();

        return view('superadmin.integrations.edit', compact('settings'));
    }

    /**
     * Gizli alanlar (client_secret, mail_password, anthropic_api_key)
     * formda boş bırakılırsa mevcut değer korunur — panelde asla düz metin
     * gösterilmiyor, sadece "kayıtlı" rozeti (bkz. view). Kaydettikten
     * sonra queue:restart tetiklenir ki Supervisor'daki uzun ömürlü queue
     * worker (Claude/e-posta işleri) yeni değerleri hemen alsın — web
     * istekleri zaten her PHP-FPM isteğinde taze config okur, restart
     * gerekmez.
     */
    public function update(Request $request): RedirectResponse
    {
        $settings = IntegrationSetting::current();

        $validated = $request->validate([
            'google_client_id' => ['nullable', 'string', 'max:255'],
            'google_client_secret' => ['nullable', 'string', 'max:1000'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_scheme' => ['nullable', 'in:,tls,ssl'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:1000'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
            'anthropic_api_key' => ['nullable', 'string', 'max:1000'],
            'iyzico_api_key' => ['nullable', 'string', 'max:1000'],
            'iyzico_secret_key' => ['nullable', 'string', 'max:1000'],
            'iyzico_sandbox' => ['nullable', 'boolean'],
        ]);

        foreach (['google_client_secret', 'mail_password', 'anthropic_api_key', 'iyzico_api_key', 'iyzico_secret_key'] as $secretField) {
            if (blank($validated[$secretField] ?? null)) {
                unset($validated[$secretField]);
            }
        }

        $validated['iyzico_sandbox'] = $request->boolean('iyzico_sandbox');

        $settings->update($validated);
        IntegrationSetting::forgetCache();

        Artisan::call('queue:restart');

        return redirect()->route('superadmin.integrations.edit')->with('status', 'Entegrasyon ayarları güncellendi.');
    }
}
