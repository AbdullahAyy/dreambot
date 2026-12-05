<x-guest-layout>
    <div class="flex min-h-screen">

        @include('partials.auth-brand-panel', [
            'heading' => 'Planınızı seçin',
            'subtitle' => 'Deneme süreniz ya da aboneliğiniz sona erdi. Bir plan seçip ödemenizi tamamlayın, botlarınız kaldığı yerden çalışmaya devam etsin.',
            'features' => [
                ['icon' => 'shield-check', 'text' => 'iyzico ile güvenli ödeme'],
                ['icon' => 'credit-card', 'text' => 'Kartınız tekrar ödeme sormadan saklanır'],
                ['icon' => 'rotate-ccw', 'text' => 'İstediğiniz zaman iptal edebilirsiniz'],
            ],
        ])

        <div class="flex w-full flex-col justify-center px-6 py-12 sm:px-12 lg:w-1/2 lg:px-16 xl:px-24">
            <div class="mx-auto w-full max-w-3xl">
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

                <h2 class="text-2xl font-bold text-[var(--text)]">Abonelik Planı</h2>
                <p class="mt-1.5 text-sm text-[var(--muted)]">Bir plan ve ödeme dönemi seçin, iyzico'nun güvenli sayfasında kartınızı kaydedin</p>

                <div class="mt-6">
                    @include('panel.subscription._checkout-form', ['plans' => $plans, 'onboarding' => true])
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>
