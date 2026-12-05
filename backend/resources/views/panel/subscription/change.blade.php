<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Plan Değişikliği</h2>
        <p class="text-xs text-[var(--muted)]">Değişikliği onaylamadan önce özetini inceleyin</p>
    </x-slot>

    @php($fmt = fn ($v) => number_format((float) $v, 2, ',', '.').'₺')
    <div class="max-w-xl space-y-6">
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6 text-sm">
            <p class="text-[var(--muted)]">Mevcut plan</p>
            <p class="font-semibold text-[var(--text)]">
                {{ $subscription->pricingPlan?->name }} ({{ $subscription->billing_period_label }}) — {{ $fmt($subscription->price) }}
            </p>
            <p class="mt-4 text-[var(--muted)]">Yeni plan</p>
            <p class="font-semibold text-[var(--text)]">
                {{ $quote->plan->name }} ({{ \App\Models\Subscription::BILLING_PERIOD_LABELS[$quote->billingPeriod] }}) — {{ $fmt($quote->price) }}
            </p>

            <div class="mt-5 border-t border-[var(--border-subtle)] pt-5">
                @if ($quote->isUpgrade())
                    <dl class="space-y-1.5">
                        <div class="flex justify-between"><dt class="text-[var(--muted)]">Yeni plan fiyatı</dt><dd>{{ $fmt($quote->price) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-[var(--muted)]">Mevcut dönemden kalan süre</dt><dd>−{{ $fmt($quote->unusedCredit) }}</dd></div>
                        @if ($quote->existingCredit > 0)
                            <div class="flex justify-between"><dt class="text-[var(--muted)]">Kredi bakiyesi</dt><dd>−{{ $fmt($quote->existingCredit) }}</dd></div>
                        @endif
                        <div class="flex justify-between font-semibold text-[var(--text)]"><dt>Bugün kartınızdan çekilecek</dt><dd>{{ $fmt($quote->charge) }}</dd></div>
                        @if ($quote->remainingCredit > 0)
                            <div class="flex justify-between text-emerald-400"><dt>Kredi bakiyenize eklenecek</dt><dd>{{ $fmt($quote->remainingCredit) }}</dd></div>
                        @endif
                    </dl>
                    <p class="mt-4 text-[var(--muted)]">Yeni plan hemen geçerli olur. Yeni dönem bugün başlar ve {{ $quote->newPeriodEndsAt?->format('d.m.Y') }} tarihinde yenilenir.</p>
                @elseif ($quote->isDowngrade())
                    <p class="text-[var(--muted)]">
                        Bugün ödeme alınmaz. Mevcut planınız {{ $quote->effectiveAt->format('d.m.Y') }} tarihine kadar sürer;
                        o tarihteki yenilemede yeni plana geçilir ve {{ $fmt($quote->price) }} tahsil edilir.
                    </p>
                @else
                    <p class="text-[var(--muted)]">Zaten bu plandasınız.</p>
                @endif
            </div>

            @if ($quote->direction !== \App\Services\Billing\PlanChangeQuote::NONE)
                <form method="POST" action="{{ route('panel.subscription.change.store') }}" class="mt-6 flex gap-2">
                    @csrf
                    <input type="hidden" name="plan_id" value="{{ $quote->plan->id }}">
                    <input type="hidden" name="billing_period" value="{{ $quote->billingPeriod }}">
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                        {{ $quote->isUpgrade() ? 'Onayla ve öde' : 'Değişikliği planla' }}
                    </button>
                    <a href="{{ route('panel.subscription.checkout') }}" class="inline-flex items-center rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-semibold text-[var(--text)]">Vazgeç</a>
                </form>
            @endif
        </section>
    </div>
</x-app-layout>
