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

        // Onboarding tamamlanmadan (bkz. EnsureOnboardingComplete) bu sayfa
        // login/register ekranlarıyla aynı (guest) tasarımda gösterilir —
        // henüz panele "girmiş" sayılmadıkları için sidebar/topbar yok.
        if (! $client->isFullyOnboarded()) {
            return view('onboarding.profile', ['client' => $client]);
        }

        return view('panel.profile', ['client' => $client, 'onboarding' => false]);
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
            'billing_type' => ['required', 'in:individual,company'],
            'legal_name' => ['required', 'string', 'max:255'],
            'tax_number' => [
                'required',
                'string',
                $request->input('billing_type') === 'individual' ? 'digits:11' : 'digits_between:10,11',
            ],
            'tax_office' => ['required_if:billing_type,company', 'nullable', 'string', 'max:255'],
            'billing_address' => ['required', 'string', 'max:500'],
            'billing_city' => ['required', 'string', 'max:255'],
            'billing_district' => ['required', 'string', 'max:255'],
            'billing_postal_code' => ['required', 'digits:5'],
        ]);

        $client->update($validated);

        // Onboarding akışında (bkz. EnsureOnboardingComplete): profil artık
        // tamamsa ve abonelik henüz aktif değilse, kullanıcıyı otomatik
        // olarak 2. adıma (abonelik) geçir — sayfada bekletip middleware'in
        // bir sonraki istekte oraya atmasını beklemeye gerek yok.
        if (! $client->hasActiveSubscription()) {
            return redirect()->route('panel.subscription.checkout')
                ->with('status', 'İşletme bilgileriniz kaydedildi. Şimdi bir abonelik planı seçin.');
        }

        return redirect()->route('panel.profile.edit')->with('status', 'İşletme profili güncellendi.');
    }
}
