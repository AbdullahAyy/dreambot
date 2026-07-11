<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Abonelik</h2>
        <p class="text-xs text-[var(--muted)]">Plan ve ödeme bilgileriniz</p>
    </x-slot>

    <div class="space-y-6 max-w-2xl">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-400">
                {{ session('error') }}
            </div>
        @endif

        @if (! $subscription)
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-500/10 text-brand-500">
                        <i data-lucide="credit-card" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-[var(--text)]">Henüz bir abonelik planı tanımlanmadı</p>
                        <p class="mt-1 text-sm text-[var(--muted)]">Bir plan seçip iyzico ile ödeme yaparak aboneliğinizi başlatın.</p>
                        <a href="{{ route('panel.subscription.checkout') }}" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                            <i data-lucide="credit-card" class="h-4 w-4"></i> Plan Seç
                        </a>
                    </div>
                </div>
            </section>
        @else
            {{-- Mevcut plan --}}
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Mevcut Plan</h2>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xl font-bold text-[var(--text)]">{{ $subscription->pricingPlan?->name ?? $subscription->plan_label }}</p>
                        @if ($subscription->price !== null)
                            <p class="mt-0.5 text-sm text-[var(--muted)]">
                                {{ number_format((float) $subscription->price, 0, ',', '.') }}₺
                                @if ($subscription->billing_period) / {{ strtolower($subscription->billing_period_label) }} @endif
                            </p>
                        @endif
                    </div>
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $subscription->status_class }}">
                        {{ $subscription->status_label }}
                    </span>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 border-t border-[var(--border-subtle)] pt-5 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium text-[var(--muted)]">Dönem Başlangıcı</p>
                        <p class="mt-1 text-sm font-semibold text-[var(--text)]">{{ $subscription->current_period_starts_at?->format('d.m.Y') ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-[var(--muted)]">Sonraki Yenileme</p>
                        <p class="mt-1 text-sm font-semibold text-[var(--text)]">{{ $subscription->current_period_ends_at?->format('d.m.Y') ?? '—' }}</p>
                    </div>
                </div>

                @if ($subscription->cancel_at_period_end)
                    <p class="mt-4 rounded-lg bg-amber-500/10 px-3 py-2 text-xs text-amber-400">
                        Bu abonelik dönem sonunda ({{ $subscription->current_period_ends_at?->format('d.m.Y') }}) iptal edilecek.
                    </p>
                @endif
            </section>

            {{-- Ödeme yöntemi --}}
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Ödeme Yöntemi</h2>

                @if ($subscription->hasPaymentMethod())
                    <div class="mt-4 flex items-center gap-4 rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] px-4 py-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[var(--card2)] text-[var(--text)]">
                            <i data-lucide="credit-card" class="h-5 w-5"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-[var(--text)]">
                                {{ $subscription->card_brand ? ucfirst($subscription->card_brand) : 'Kart' }}
                                •••• {{ $subscription->card_last4 }}
                            </p>
                            @if ($subscription->card_expiry)
                                <p class="text-xs text-[var(--muted)]">Son kullanma: {{ $subscription->card_expiry }}</p>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="mt-4 text-sm text-[var(--muted)]">Henüz kayıtlı bir ödeme yöntemi yok.</p>
                @endif

                <a href="{{ route('panel.subscription.checkout') }}"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    {{ $subscription->hasPaymentMethod() ? 'Kartı Güncelle' : 'Kart Ekle' }}
                </a>
                <p class="mt-2 text-xs text-[var(--muted)]">
                    Ödemeleriniz iyzico üzerinden güvenle işlenir. Kart bilgileriniz hiçbir zaman doğrudan bizim sunucularımızda saklanmaz.
                </p>
            </section>

            {{-- Ödeme geçmişi --}}
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Ödeme Geçmişi</h2>

                @if ($payments->isEmpty())
                    <p class="mt-4 text-sm text-[var(--muted)]">Henüz bir ödeme kaydı yok.</p>
                @else
                    <div class="mt-4 space-y-2">
                        @foreach ($payments as $payment)
                            <div class="flex items-center gap-4 rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] px-4 py-3.5">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $payment->status === 'succeeded' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500' }}">
                                    <i data-lucide="{{ $payment->status === 'succeeded' ? 'check' : 'x' }}" class="h-5 w-5"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-[var(--text)]">
                                        {{ number_format((float) $payment->amount, 0, ',', '.') }}{{ $payment->currency === 'TRY' ? '₺' : ' '.$payment->currency }}
                                    </p>
                                    <p class="text-xs text-[var(--muted)]">
                                        {{ ($payment->paid_at ?? $payment->created_at)?->format('d.m.Y H:i') }}
                                        @if ($payment->status === 'failed' && $payment->failure_reason)
                                            — {{ $payment->failure_reason }}
                                        @endif
                                    </p>
                                </div>
                                <span class="inline-flex shrink-0 items-center rounded-full px-3 py-1 text-xs font-semibold {{ $payment->status === 'succeeded' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500' }}">
                                    {{ $payment->status === 'succeeded' ? 'Başarılı' : 'Başarısız' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Plan değişikliği --}}
            <section class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)]/60 p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-500/10 text-brand-500">
                        <i data-lucide="arrow-up-right" class="h-5 w-5"></i>
                    </span>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-[var(--text)]">Planınızı değiştirmek mi istiyorsunuz?</p>
                        <p class="mt-1 text-sm text-[var(--muted)]">Yükseltme veya düşürme bir sonraki yenilemede geçerli olur.</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('panel.subscription.checkout') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                                <i data-lucide="arrow-up-right" class="h-4 w-4"></i> Plan Değiştir
                            </a>

                            @if (! $subscription->cancel_at_period_end)
                                <form method="POST" action="{{ route('panel.subscription.cancel') }}"
                                    onsubmit="return confirm('Aboneliğinizi dönem sonunda iptal etmek istediğinize emin misiniz?');">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-semibold text-rose-500 transition hover:bg-rose-500/10">
                                        <i data-lucide="x" class="h-4 w-4"></i> Aboneliği İptal Et
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
