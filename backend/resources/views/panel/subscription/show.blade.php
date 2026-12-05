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
            @if ($subscription->onTrial())
                <section class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-6">
                    <p class="text-sm font-semibold text-[var(--text)]">
                        Ücretsiz deneme: {{ \App\Services\Billing\SubscriptionLifecycle::daysLeft($subscription->trial_ends_at) }} gün kaldı
                    </p>
                    <p class="mt-1 text-sm text-[var(--muted)]">
                        Deneme süreniz {{ $subscription->trial_ends_at->format('d.m.Y H:i') }} tarihinde bitiyor. Bitmeden plan seçerseniz
                        kalan günleriniz yanmaz, ilk dönem deneme bitişinden itibaren başlar. Plan seçilmezse botlarınız duraklatılır.
                    </p>
                    <a href="{{ route('panel.subscription.checkout') }}" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                        <i data-lucide="credit-card" class="h-4 w-4"></i> Plan Seç
                    </a>
                </section>
            @endif

            {{-- Mevcut plan --}}
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Mevcut Plan</h2>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xl font-bold text-[var(--text)]">{{ $subscription->pricingPlan?->name ?? $subscription->plan_label ?? 'Ücretsiz deneme' }}</p>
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

                @if ($subscription->status === \App\Models\Subscription::PAST_DUE)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-rose-500/10 px-3 py-2 text-xs text-rose-400">
                        <span>
                            Yenileme ödemeniz alınamadı, botlarınız duraklatıldı.
                            @if ($subscription->next_retry_at) Kartınız {{ $subscription->next_retry_at->format('d.m.Y') }} tarihinde tekrar denenecek. @endif
                        </span>
                        <a href="{{ route('panel.subscription.card') }}" class="rounded-lg bg-rose-500/20 px-3 py-1.5 font-semibold text-rose-300 transition hover:bg-rose-500/30">Kartı güncelle ve öde</a>
                    </div>
                @endif

                @if ($subscription->pendingPlan)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[var(--card2)] px-3 py-2 text-xs text-[var(--muted)]">
                        <span>
                            {{ $subscription->current_period_ends_at?->format('d.m.Y') }} tarihinde
                            {{ $subscription->pendingPlan->name }} ({{ \App\Models\Subscription::BILLING_PERIOD_LABELS[$subscription->pending_billing_period] ?? '' }})
                            planına geçilecek.
                        </span>
                        <form method="POST" action="{{ route('panel.subscription.change.cancel') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg px-3 py-1.5 font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">Vazgeç</button>
                        </form>
                    </div>
                @endif

                @if ($subscription->next_price !== null && $subscription->next_price_applies_from)
                    <p class="mt-4 rounded-lg bg-[var(--card2)] px-3 py-2 text-xs text-[var(--muted)]">
                        Planınızın fiyatı değişti. Yeni fiyat ({{ number_format((float) $subscription->next_price, 2, ',', '.') }}₺)
                        {{ \App\Services\Billing\PriceChangeNotifier::firstRenewalOnOrAfter($subscription, $subscription->next_price_applies_from)->format('d.m.Y') }}
                        tarihindeki yenilemeden itibaren uygulanacak.
                    </p>
                @endif

                @if ((float) $subscription->credit_balance > 0)
                    <p class="mt-4 rounded-lg bg-emerald-500/10 px-3 py-2 text-xs text-emerald-400">
                        Kredi bakiyeniz: {{ number_format((float) $subscription->credit_balance, 2, ',', '.') }}₺ (sonraki yenilemelerden düşülür).
                    </p>
                @endif

                @if ($subscription->isCancelScheduled())
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-amber-500/10 px-3 py-2 text-xs text-amber-400">
                        <span>Bu abonelik dönem sonunda ({{ $subscription->current_period_ends_at?->format('d.m.Y') }}) iptal edilecek.</span>
                        @if ($subscription->current_period_ends_at?->isFuture())
                            <form method="POST" action="{{ route('panel.subscription.resume') }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-amber-500/20 px-3 py-1.5 font-semibold text-amber-300 transition hover:bg-amber-500/30">
                                    İptali geri al
                                </button>
                            </form>
                        @endif
                    </div>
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

                <a href="{{ $subscription->hasStoredCard() ? route('panel.subscription.card') : route('panel.subscription.checkout') }}"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    {{ $subscription->hasStoredCard() ? 'Kartı Güncelle' : 'Kart Ekle' }}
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
                                <span class="inline-flex shrink-0 items-center rounded-full px-3 py-1 text-xs font-semibold {{ $payment->status === 'failed' ? 'bg-rose-500/10 text-rose-500' : 'bg-emerald-500/10 text-emerald-500' }}">
                                    {{ ['succeeded' => 'Başarılı', 'refunded' => 'İade edildi', 'failed' => 'Başarısız'][$payment->status] ?? $payment->status }}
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
                        <p class="mt-1 text-sm text-[var(--muted)]">Yükseltme hemen geçerli olur, kalan süreniz yeni plandan düşülür. Düşürme dönem sonunda uygulanır.</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('panel.subscription.checkout') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                                <i data-lucide="arrow-up-right" class="h-4 w-4"></i> Plan Değiştir
                            </a>
                        </div>

                        @if ($subscription->status === \App\Models\Subscription::ACTIVE)
                            <details class="mt-4 rounded-xl border border-[var(--border-subtle)] p-4">
                                <summary class="cursor-pointer text-sm font-semibold text-rose-500">Aboneliği iptal et</summary>
                                <form method="POST" action="{{ route('panel.subscription.cancel') }}" class="mt-4 space-y-3">
                                    @csrf
                                    <p class="text-xs text-[var(--muted)]">
                                        Aboneliğiniz dönem sonunda ({{ $subscription->current_period_ends_at?->format('d.m.Y') }}) sona erer; o tarihe kadar
                                        her şey çalışmaya devam eder ve iptali geri alabilirsiniz.
                                    </p>
                                    <div>
                                        <label for="reason" class="text-xs font-medium text-[var(--muted)]">Neden ayrılıyorsunuz? (isteğe bağlı)</label>
                                        <select id="reason" name="reason" class="mt-1 w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2 text-sm text-[var(--text)]">
                                            <option value="">Seçmek istemiyorum</option>
                                            @foreach (\App\Http\Controllers\Panel\SubscriptionController::CANCELLATION_REASONS as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="reason_note" class="text-xs font-medium text-[var(--muted)]">Eklemek istedikleriniz (isteğe bağlı)</label>
                                        <textarea id="reason_note" name="reason_note" rows="2" maxlength="400" class="mt-1 w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2 text-sm text-[var(--text)]"></textarea>
                                    </div>
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-semibold text-rose-500 transition hover:bg-rose-500/10">
                                        <i data-lucide="x" class="h-4 w-4"></i> Dönem sonunda iptal et
                                    </button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
