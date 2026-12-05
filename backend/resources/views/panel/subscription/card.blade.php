<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Kart Güncelleme</h2>
        <p class="text-xs text-[var(--muted)]">Yenilemelerde kullanılan kartı değiştirin</p>
    </x-slot>

    <div class="max-w-xl space-y-6"
        x-data="{
            loading: false,
            error: @js(session('error')),
            paymentUrl: null,
            async start() {
                this.loading = true;
                this.error = null;
                try {
                    const res = await fetch('{{ route('panel.subscription.card.start') }}', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    });
                    const data = await res.json();
                    if (! res.ok) { this.error = data.error ?? 'Ödeme başlatılamadı.'; return; }
                    this.paymentUrl = data.payment_page_url;
                } catch (e) {
                    this.error = 'Bir hata oluştu, lütfen tekrar deneyin.';
                } finally {
                    this.loading = false;
                }
            },
        }">
        <div x-show="error" x-cloak class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-400" x-text="error"></div>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <p class="text-sm text-[var(--muted)]">Kayıtlı kart</p>
            <p class="mt-1 text-sm font-semibold text-[var(--text)]">
                {{ $subscription->card_brand ? ucfirst($subscription->card_brand) : 'Kart' }} •••• {{ $subscription->card_last4 }}
            </p>

            @if ($recovery)
                <p class="mt-4 rounded-lg bg-rose-500/10 px-3 py-2 text-sm text-rose-400">
                    Yenileme ödemeniz alınamadı. Yeni kartınızla {{ number_format($amount, 2, ',', '.') }}₺ tahsil edilecek;
                    ödeme alınınca aboneliğiniz ve botlarınız hemen yeniden aktif olur.
                </p>
            @else
                <p class="mt-4 text-sm text-[var(--muted)]">
                    Kartınızı doğrulamak için {{ number_format($amount, 2, ',', '.') }}₺ çekilir ve hemen iade edilir.
                    Sonraki yenilemeler yeni kartınızdan alınır.
                </p>
            @endif

            <button type="button" @click="start()" :disabled="loading"
                class="mt-5 inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600 disabled:opacity-60">
                <i data-lucide="credit-card" class="h-4 w-4"></i>
                <span x-show="!loading">{{ $recovery ? 'Kartı güncelle ve öde' : 'Yeni kart ekle' }}</span>
                <span x-show="loading" x-cloak>Yükleniyor...</span>
            </button>
        </section>

        <div x-show="paymentUrl" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" style="display: none;">
            <div class="relative flex w-full max-w-md flex-col overflow-hidden rounded-2xl bg-[var(--card)] shadow-2xl" style="height: 640px;" @click.outside="paymentUrl = null">
                <div class="flex items-center justify-between border-b border-[var(--border-subtle)] px-4 py-3">
                    <span class="text-sm font-semibold text-[var(--text)]">Güvenli Ödeme</span>
                    <button type="button" @click="paymentUrl = null" class="text-[var(--muted)] transition hover:text-[var(--text)]">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>
                <iframe :src="paymentUrl" class="h-full w-full flex-1 border-0"></iframe>
            </div>
        </div>
    </div>
</x-app-layout>
