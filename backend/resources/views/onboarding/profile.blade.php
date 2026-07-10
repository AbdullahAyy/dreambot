<x-guest-layout>
    <div class="flex min-h-screen">

        @include('partials.auth-brand-panel', [
            'heading' => 'Hesabınızı tamamlayın',
            'subtitle' => 'Panelinizi kullanmaya başlamadan önce işletme ve fatura bilgilerinizi girin.',
            'features' => [
                ['icon' => 'building-2', 'text' => 'AI teklif üretimi için işletme bilgileriniz'],
                ['icon' => 'receipt', 'text' => 'Faturalarınız için doğru vergi/adres bilgisi'],
                ['icon' => 'credit-card', 'text' => 'Son adımda bir abonelik planı seçeceksiniz'],
            ],
        ])

        <div class="flex w-full flex-col justify-center px-6 py-12 sm:px-12 lg:w-1/2 lg:px-16 xl:px-24">
            <div class="mx-auto w-full max-w-2xl">
                <!-- Mobile logo -->
                @php($siteSettings = \App\Models\SiteSetting::current())
                <a href="/" class="mb-8 flex items-center gap-3 lg:hidden">
                    @if ($siteSettings->logo_url)
                        <img src="{{ $siteSettings->logo_url }}" alt="{{ $siteSettings->site_name ?? config('app.name') }}" class="h-10 w-auto max-w-[8rem] shrink-0 object-contain">
                    @else
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500 text-white shadow-sm shadow-brand-200">
                            <i data-lucide="message-circle" class="h-5 w-5"></i>
                        </div>
                    @endif
                    <span class="text-sm font-bold text-[var(--text)]">{{ $siteSettings->site_name ?? config('app.name') }}</span>
                </a>

                <x-onboarding-steps :current="1" />

                <h2 class="text-2xl font-bold text-[var(--text)]">İşletme Bilgileri</h2>
                <p class="mt-1.5 text-sm text-[var(--muted)]">AI'ya aktarılacak bilgiler ve fatura bilgileriniz</p>

                @if (session('status'))
                    <div class="mt-4 rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                        {{ session('status') }}
                    </div>
                @endif

                <div class="mt-6">
                    @include('panel._profile-form', ['client' => $client, 'onboarding' => true])
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>
