<section>
    <header>
        <h2 class="text-lg font-medium text-[var(--text)]">İki Faktörlü Kimlik Doğrulama (2FA)</h2>
        <p class="mt-1 text-sm text-[var(--muted)]">
            Hesabınıza, şifrenize ek olarak authenticator uygulamanızdan (ör. Google Authenticator) bir kodla ekstra bir güvenlik katmanı ekleyin.
        </p>
    </header>

    <div class="mt-6">
        @if (session('status') === 'two-factor-required')
            <p class="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-500">
                Yönetim paneline erişmek için önce iki faktörlü doğrulamayı etkinleştirmeniz gerekiyor.
            </p>
        @endif

        @if ($user->hasTwoFactorEnabled())
            <div class="flex items-center gap-2 text-sm font-medium text-emerald-500">
                <i data-lucide="shield-check" class="h-4 w-4"></i> 2FA etkin
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('two-factor.recovery-codes') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                    <i data-lucide="key" class="h-4 w-4"></i> Kurtarma Kodlarını Görüntüle
                </a>

                <form method="POST" action="{{ route('two-factor.disable') }}" onsubmit="return confirm('2FA\'yı devre dışı bırakmak istediğinize emin misiniz?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-rose-500/30 px-4 py-2.5 text-sm font-semibold text-rose-500 transition hover:bg-rose-500/10">
                        <i data-lucide="shield-off" class="h-4 w-4"></i> Devre Dışı Bırak
                    </button>
                </form>
            </div>
        @else
            <div class="flex items-center gap-2 text-sm font-medium text-[var(--muted)]">
                <i data-lucide="shield" class="h-4 w-4"></i> 2FA kapalı
            </div>

            <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                    <i data-lucide="shield-check" class="h-4 w-4"></i> 2FA'yı Etkinleştir
                </button>
            </form>
        @endif

        @if (session('status') === 'two-factor-disabled')
            <p class="mt-3 text-sm text-[var(--muted)]">2FA devre dışı bırakıldı.</p>
        @endif
    </div>
</section>
