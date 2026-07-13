<x-guest-layout>
    <div class="flex min-h-screen items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-500/10 text-brand-500">
                <i data-lucide="shield-check" class="h-6 w-6"></i>
            </div>

            <h2 class="mt-4 text-2xl font-bold text-[var(--text)]">İki Faktörlü Doğrulama</h2>
            <p class="mt-1.5 text-sm text-[var(--muted)]">
                Authenticator uygulamanızdaki 6 haneli kodu, ya da bir kurtarma kodunu girin.
            </p>

            <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="code" class="mb-1.5 block text-sm font-medium text-[var(--text)]">Kod</label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus
                        placeholder="123456"
                        class="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] px-4 py-2.5 text-center text-lg tracking-widest placeholder:text-[var(--muted)] focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition">
                    <x-input-error :messages="$errors->get('code')" class="mt-1.5" />
                </div>

                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600 active:bg-brand-700">
                    <i data-lucide="log-in" class="h-4 w-4"></i> Doğrula
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-[var(--muted)]">
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Giriş ekranına dön</a>
            </p>
        </div>
    </div>
</x-guest-layout>
