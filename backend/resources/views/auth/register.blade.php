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

                <div class="my-6 flex items-center gap-3">
                    <div class="h-px flex-1 bg-[var(--border-subtle)]"></div>
                    <span class="text-xs font-medium text-[var(--muted)]">veya</span>
                    <div class="h-px flex-1 bg-[var(--border-subtle)]"></div>
                </div>

                <a href="{{ route('auth.google.redirect') }}"
                    class="flex w-full items-center justify-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] shadow-sm transition hover:bg-[var(--page)]">
                    <svg class="h-4 w-4" viewBox="0 0 48 48" aria-hidden="true">
                        <path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303c-1.649 4.657-6.08 8-11.303 8-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/>
                        <path fill="#FF3D00" d="M6.306 14.691l6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/>
                        <path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238C29.211 35.091 26.715 36 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/>
                        <path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303a12.04 12.04 0 01-4.087 5.571l.003-.002 6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/>
                    </svg>
                    Google ile Kayıt Ol
                </a>

                <p class="mt-6 text-center text-sm text-[var(--muted)]">
                    Zaten hesabınız var mı?
                    <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Giriş yapın</a>
                </p>
            </div>
        </div>

    </div>
</x-guest-layout>
