<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\Billing\SubscriptionLifecycle;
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
        $wasOnboarded = $client->isFullyOnboarded();

        if ($request->filled('billing_phone')) {
            $request->merge(['billing_phone' => self::normalizePhone($request->input('billing_phone'))]);
        }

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
            // normalizePhone() sonrası: +90 ve 10 haneli ulusal numara.
            'billing_phone' => ['required', 'regex:/^\+90[2-5]\d{9}$/'],
        ], [
            'billing_phone.regex' => 'Geçerli bir Türkiye telefon numarası girin (ör. 0532 123 45 67).',
        ]);

        $client->update($validated);

        // Onboarding akışında (bkz. EnsureOnboardingComplete): deneme süresi
        // ya da abonelik sürüyorsa doğrudan panele, sürmüyorsa plan seçimine.
        if (! $client->subscription) {
            app(SubscriptionLifecycle::class)->startTrial($client);
        }

        if (! $client->hasActiveSubscription()) {
            return redirect()->route('panel.subscription.checkout');
        }

        if (! $wasOnboarded) {
            $trialEndsAt = $client->subscription?->onTrial() ? $client->subscription->trial_ends_at : null;

            return redirect()->route('panel.dashboard')->with('status', $trialEndsAt
                ? 'Hoş geldiniz! Ücretsiz deneme süreniz '.$trialEndsAt->format('d.m.Y').' tarihine kadar sürüyor.'
                : 'İşletme profili kaydedildi.');
        }

        return redirect()->route('panel.profile.edit')->with('status', 'İşletme profili güncellendi.');
    }

    /**
     * "0532 123 45 67", "+90 (532) 123-45-67", "5321234567" gibi girişleri
     * +905321234567 biçimine çevirir. Tanınmayan biçimler olduğu gibi
     * bırakılır ve validasyonda reddedilir.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        $national = match (true) {
            strlen($digits) === 12 && str_starts_with($digits, '90') => substr($digits, 2),
            strlen($digits) === 11 && str_starts_with($digits, '0') => substr($digits, 1),
            strlen($digits) === 10 => $digits,
            default => null,
        };

        return $national !== null ? '+90'.$national : $phone;
    }
}
