<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Plan Seç</h2>
        <p class="text-xs text-[var(--muted)]">Bir plan ve ödeme dönemi seçin, iyzico'nun güvenli sayfasında kartınızı kaydedin</p>
    </x-slot>

    <div class="max-w-4xl space-y-6" x-data="{ period: 'monthly' }">
        @if (session('error'))
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-400">
                {{ session('error') }}
            </div>
        @endif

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

                    <form method="POST" action="{{ route('panel.subscription.checkout.start') }}" class="mt-6">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <input type="hidden" name="billing_period" :value="period">
                        <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                            Seç
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        @if ($plans->isEmpty())
            <p class="text-center text-sm text-[var(--muted)]">Henüz tanımlı bir plan yok.</p>
        @endif
    </div>
</x-app-layout>
