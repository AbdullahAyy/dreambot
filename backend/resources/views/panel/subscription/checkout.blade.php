<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Plan Seç</h2>
        <p class="text-xs text-[var(--muted)]">Bir plan ve ödeme dönemi seçin, iyzico'nun güvenli sayfasında kartınızı kaydedin</p>
    </x-slot>

    <div class="max-w-4xl space-y-6"
        x-data="{
            period: 'monthly',
            loading: false,
            error: @js(session('error')),
            paymentUrl: null,
            async selectPlan(planId) {
                this.loading = true;
                this.error = null;
                try {
                    const res = await fetch('{{ route('panel.subscription.checkout.start') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ plan_id: planId, billing_period: this.period }),
                    });
                    const data = await res.json();
                    if (! res.ok) {
                        this.error = data.error ?? 'Ödeme başlatılamadı.';
                        return;
                    }
                    this.paymentUrl = data.payment_page_url;
                } catch (e) {
                    this.error = 'Bir hata oluştu, lütfen tekrar deneyin.';
                } finally {
                    this.loading = false;
                }
            },
        }">
        @if ($onboarding)
            <x-onboarding-steps :current="2" />
        @endif

        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <div x-show="error" x-cloak class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-400" x-text="error"></div>

        <div class="flex items-center justify-center gap-3">
            <span class="text-sm font-medium" :class="period === 'monthly' ? 'text-[var(--text)]' : 'text-[var(--muted)]'">Aylık</span>
            <button type="button" role="switch" :aria-checked="period === 'yearly'"
                @click="period = period === 'monthly' ? 'yearly' : 'monthly'"
                class="relative inline-flex h-6 w-11 items-center rounded-full bg-[var(--card2)] transition">
                <span class="inline-block h-4 w-4 transform rounded-full bg-brand-500 transition"
                    :class="period === 'yearly' ? 'translate-x-6' : 'translate-x-1'"></span>
            </button>
            <span class="text-sm font-medium" :class="period === 'yearly' ? 'text-[var(--text)]' : 'text-[var(--muted)]'">Yıllık</span>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <div class="flex flex-col rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                    <h3 class="text-lg font-bold text-[var(--text)]">{{ $plan->name }}</h3>

                    <p class="mt-2 text-2xl font-bold text-[var(--text)]">
                        <span x-show="period === 'monthly'">{{ number_format((float) $plan->monthly_price, 0, ',', '.') }}₺<span class="text-sm font-normal text-[var(--muted)]"> / ay</span></span>
                        <span x-show="period === 'yearly'" x-cloak>{{ number_format((float) $plan->yearly_price, 0, ',', '.') }}₺<span class="text-sm font-normal text-[var(--muted)]"> / yıl</span></span>
                    </p>

                    @if ($plan->features)
                        <ul class="mt-4 space-y-2 text-sm text-[var(--muted)]">
                            @foreach ($plan->features as $feature)
                                <li class="flex items-start gap-2">
                                    <i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-500"></i>
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <button type="button" @click="selectPlan({{ $plan->id }})" :disabled="loading"
                        class="mt-6 w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-show="!loading">Seç</span>
                        <span x-show="loading" x-cloak>Yükleniyor...</span>
                    </button>
                </div>
            @endforeach
        </div>

        @if ($plans->isEmpty())
            <p class="text-center text-sm text-[var(--muted)]">Henüz tanımlı bir plan yok.</p>
        @endif

        {{-- Ödeme modalı: iyzico'nun sayfası ayrı bir sekmeye/domain'e geçmeden
             kendi sayfamızda bir iframe içinde açılır (bkz. PaymentCallbackController). --}}
        <div x-show="paymentUrl" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
            style="display: none;">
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
