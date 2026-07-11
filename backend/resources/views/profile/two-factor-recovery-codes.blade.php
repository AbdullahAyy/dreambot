<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Kurtarma Kodları</h2>
    </x-slot>

    <div class="max-w-lg space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <p class="text-sm text-[var(--muted)]">
                Authenticator uygulamanıza erişemediğinizde bu kodlardan birini kullanarak giriş yapabilirsiniz.
                Her kod yalnızca bir kez kullanılabilir — güvenli bir yerde saklayın.
            </p>

            <div class="mt-4 grid grid-cols-1 gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] p-4 font-mono text-sm text-[var(--text)] sm:grid-cols-2">
                @forelse ($recoveryCodes as $code)
                    <span>{{ $code }}</span>
                @empty
                    <span class="text-[var(--muted)]">Tüm kurtarma kodlarınız kullanıldı.</span>
                @endforelse
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('two-factor.recovery-codes.regenerate') }}" onsubmit="return confirm('Yeni kodlar üretilirse eski kodlarınız geçersiz olur. Devam edilsin mi?');">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                        <i data-lucide="refresh-cw" class="h-4 w-4"></i> Yeni Kodlar Üret
                    </button>
                </form>
                <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-[var(--muted)] hover:text-[var(--text)]">Profile Dön</a>
            </div>
        </section>
    </div>
</x-app-layout>
