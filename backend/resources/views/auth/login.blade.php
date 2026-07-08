<x-guest-layout>
    <div class="flex min-h-screen">

        @include('partials.auth-brand-panel', [
            'heading' => 'Müşterilerinizi yönetmeye devam edin',
            'subtitle' => 'Chatbot\'larınızı, sorularınızı ve gelen teklif taleplerini tek panelden takip edin.',
            'features' => [
                ['icon' => 'message-circle', 'text' => '7/24 çalışan akıllı teklif chatbot\'u'],
                ['icon' => 'zap', 'text' => 'Claude AI ile anında yanıt'],
                ['icon' => 'bar-chart-3', 'text' => 'Dönüşüm oranlarını raporlayın'],
            ],
        ])

        <!-- Right: login form -->
        <div class="flex w-full flex-col justify-center px-6 py-12 sm:px-12 lg:w-1/2 lg:px-16 xl:px-24">
            <div class="mx-auto w-full max-w-sm">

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

                <h2 class="text-2xl font-bold text-[var(--text)]">Tekrar hoş geldiniz</h2>
                <p class="mt-1.5 text-sm text-[var(--muted)]">Hesabınıza giriş yapın</p>

                <x-auth-session-status class="mt-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-[var(--text)]">E-posta</label>
                        <div class="relative">
                            <i data-lucide="mail" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--muted)]"></i>
                            <input id="email" name="email" type="email" autocomplete="username" placeholder="ornek@sirket.com" required autofocus
                                value="{{ old('email') }}"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] py-2.5 pl-10 pr-4 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="password" class="block text-sm font-medium text-[var(--text)]">Şifre</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">Şifrenizi mi unuttunuz?</a>
                            @endif
                        </div>
                        <div class="relative">
                            <i data-lucide="lock" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--muted)]"></i>
                            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] py-2.5 pl-10 pr-4 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-[var(--text)]">
                        <input type="checkbox" name="remember" class="h-4 w-4 rounded border-[var(--border-subtle)] text-brand-500 focus:ring-2 focus:ring-brand-500/30" />
                        Beni hatırla
                    </label>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600 active:bg-brand-700">
                        <i data-lucide="log-in" class="h-4 w-4"></i> Giriş Yap
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-[var(--muted)]">
                    Hesabınız yok mu?
                    <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700">Hesap oluşturun</a>
                </p>
            </div>
        </div>

    </div>
</x-guest-layout>
