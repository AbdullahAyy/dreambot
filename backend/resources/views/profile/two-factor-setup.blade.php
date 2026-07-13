<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">2FA Kurulumu</h2>
    </x-slot>

    <div class="max-w-lg space-y-6">
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h3 class="text-sm font-semibold text-[var(--text)]">1. QR Kodunu Tarayın</h3>
            <p class="mt-1 text-sm text-[var(--muted)]">
                Google Authenticator, Microsoft Authenticator veya benzeri bir uygulamayla aşağıdaki QR kodu tarayın.
            </p>
            <div class="mt-4 flex justify-center rounded-xl bg-white p-4">
                {!! $qrCodeSvg !!}
            </div>
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h3 class="text-sm font-semibold text-[var(--text)]">2. Doğrulama Kodunu Girin</h3>
            <p class="mt-1 text-sm text-[var(--muted)]">Uygulamada görünen 6 haneli kodu girip onaylayın.</p>

            <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <x-input-label for="code" value="Doğrulama Kodu" />
                    <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus maxlength="6"
                        class="mt-1 block w-full max-w-[10rem] rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-center text-lg tracking-widest transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                    <x-input-error :messages="$errors->get('code')" class="mt-1.5" />
                </div>

                <div class="flex items-center gap-3">
                    <x-primary-button>
                        <i data-lucide="check" class="h-4 w-4"></i> Onayla ve Etkinleştir
                    </x-primary-button>
                    <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-[var(--muted)] hover:text-[var(--text)]">Vazgeç</a>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
