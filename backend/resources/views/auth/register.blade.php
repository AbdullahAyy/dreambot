<x-guest-layout>
    <div class="flex min-h-screen">

        @include('partials.auth-brand-panel', [
            'heading' => 'Hesabınızı ücretsiz oluşturun',
            'subtitle' => 'Birkaç dakikada kurulum yapın, işletmeniz için ilk chatbot\'unuzu hemen yayına alın.',
            'features' => [
                ['icon' => 'bot', 'text' => 'Kayıt olur olmaz hazır bir chatbot'],
                ['icon' => 'palette', 'text' => 'Markanıza özel tema ve maskot'],
                ['icon' => 'shield-check', 'text' => 'Güvenli, izole hesap verisi'],
            ],
        ])

        <!-- Right: register form -->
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

                <h2 class="text-2xl font-bold text-[var(--text)]">Hesap oluştur</h2>
                <p class="mt-1.5 text-sm text-[var(--muted)]">Ücretsiz başlayın, istediğiniz zaman iptal edin</p>

                <!-- Validation errors -->
                @if ($errors->any())
                    <div class="mt-6 rounded-xl border border-rose-500/30 bg-rose-500/10 p-3 text-sm text-rose-400">
                        <ul class="list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="company_name" class="mb-1.5 block text-sm font-medium text-[var(--text)]">Şirket Adı</label>
                        <div class="relative">
                            <i data-lucide="building-2" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--muted)]"></i>
                            <input id="company_name" name="company_name" type="text" placeholder="Örnek Şirket" required autofocus
                                value="{{ old('company_name') }}"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] py-2.5 pl-10 pr-4 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="sector" class="mb-1.5 block text-sm font-medium text-[var(--text)]">Sektör</label>
                            <input id="sector" name="sector" type="text" placeholder="Restoran, emlak…"
                                value="{{ old('sector') }}"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] px-4 py-2.5 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                        <div>
                            <label for="website_url" class="mb-1.5 block text-sm font-medium text-[var(--text)]">Web Sitesi</label>
                            <input id="website_url" name="website_url" type="url" placeholder="https://"
                                value="{{ old('website_url') }}"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] px-4 py-2.5 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                    </div>

                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-medium text-[var(--text)]">Adınız Soyadınız</label>
                        <div class="relative">
                            <i data-lucide="user" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--muted)]"></i>
                            <input id="name" name="name" type="text" autocomplete="name" placeholder="Ad Soyad" required
                                value="{{ old('name') }}"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] py-2.5 pl-10 pr-4 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-[var(--text)]">E-posta</label>
                        <div class="relative">
                            <i data-lucide="mail" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--muted)]"></i>
                            <input id="email" name="email" type="email" autocomplete="username" placeholder="ornek@ajans.com" required
                                value="{{ old('email') }}"
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] py-2.5 pl-10 pr-4 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium text-[var(--text)]">Şifre</label>
                        <div class="relative">
                            <i data-lucide="lock" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--muted)]"></i>
                            <input id="password" name="password" type="password" autocomplete="new-password" placeholder="••••••••" required
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] py-2.5 pl-10 pr-4 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-[var(--text)]">Şifre (Tekrar)</label>
                        <div class="relative">
                            <i data-lucide="lock" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--muted)]"></i>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="••••••••" required
                                class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] py-2.5 pl-10 pr-4 text-sm placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition" />
                        </div>
                    </div>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600 active:bg-brand-700">
                        <i data-lucide="user-plus" class="h-4 w-4"></i> Hesap Oluştur
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-[var(--muted)]">
                    Zaten hesabınız var mı?
                    <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Giriş yapın</a>
                </p>
            </div>
        </div>

    </div>
</x-guest-layout>
