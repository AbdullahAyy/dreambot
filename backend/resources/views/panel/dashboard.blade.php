<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Panel</h2>
        <p class="text-xs text-[var(--muted)]">Hoş geldiniz, {{ Auth::user()->name }}</p>
    </x-slot>

    @php
        $statusLabels = ['queued' => 'Gönderiliyor', 'sent' => 'Gönderildi', 'failed' => 'Gönderilemedi'];
        $statusClasses = [
            'queued' => 'bg-amber-500/10 text-amber-400',
            'sent' => 'bg-emerald-500/10 text-emerald-400',
            'failed' => 'bg-rose-500/10 text-rose-400',
        ];
    @endphp

    <div class="space-y-6">
        <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <div class="flex items-start gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-500/10 text-brand-500">
                    <i data-lucide="bot" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-sm text-[var(--text)]">
                        <span class="font-semibold text-[var(--text)]">{{ Auth::user()->client->company_name }}</span> için
                        chatbot ayarlarınızı buradan yönetebilirsiniz.
                    </p>

                    @if ($bot)
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('bots.edit', $bot) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                                <i data-lucide="settings" class="h-4 w-4"></i> Bot Ayarları
                            </a>
                            <a href="{{ route('bots.flow.edit', $bot) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:border-[var(--border-subtle)] hover:bg-[var(--page)]">
                                <i data-lucide="workflow" class="h-4 w-4"></i> Soru Akışı
                            </a>
                            <a href="{{ route('bots.offer-template.edit', $bot) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:border-[var(--border-subtle)] hover:bg-[var(--page)]">
                                <i data-lucide="mail" class="h-4 w-4"></i> Teklif Mektubu
                            </a>
                            <a href="{{ route('panel.profile.edit') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:border-[var(--border-subtle)] hover:bg-[var(--page)]">
                                <i data-lucide="building-2" class="h-4 w-4"></i> İşletme Profili
                            </a>
                        </div>
                    @else
                        <p class="mt-4 text-sm text-[var(--muted)]">Bot bilgisi bulunamadı, lütfen destek ile iletişime geçin.</p>
                    @endif
                </div>
            </div>
        </div>

        @if ($bot && $monthSummary)
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                    <p class="text-xs font-medium text-[var(--muted)]">Bu Ay Oturum</p>
                    <p class="mt-1 text-2xl font-bold text-[var(--text)]">{{ $monthSummary['widget_opened'] }}</p>
                </div>
                <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                    <p class="text-xs font-medium text-[var(--muted)]">Tamamlanma Oranı</p>
                    <p class="mt-1 text-2xl font-bold text-[var(--text)]">{{ $monthSummary['completion_rate'] !== null ? $monthSummary['completion_rate'].'%' : '—' }}</p>
                </div>
                <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                    <p class="text-xs font-medium text-[var(--muted)]">Gönderilen Teklif</p>
                    <p class="mt-1 text-2xl font-bold text-[var(--text)]">{{ $offersSentThisMonth }}</p>
                </div>
            </section>

            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Bu Ayki Huni</h2>
                @php
                    $funnelMax = max($monthSummary['site_visits'], $monthSummary['widget_opened'], $monthSummary['completed'], 1);
                    $funnelStages = [
                        ['label' => 'Site Ziyareti', 'value' => $monthSummary['site_visits']],
                        ['label' => 'Widget Açılma', 'value' => $monthSummary['widget_opened']],
                        ['label' => 'Tamamlanan', 'value' => $monthSummary['completed']],
                    ];
                @endphp
                <div class="mt-4 space-y-3">
                    @foreach ($funnelStages as $stage)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="text-[var(--muted)]">{{ $stage['label'] }}</span>
                                <span class="font-semibold text-[var(--text)]">{{ $stage['value'] }}</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-[var(--card2)]">
                                <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-400" style="width: {{ max(2, round($stage['value'] / $funnelMax * 100)) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($bot)
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Son Teklifler</h2>

                @if ($recentOffers->isEmpty())
                    <p class="mt-4 text-sm text-[var(--muted)]">Henüz gönderilmiş bir teklif yok.</p>
                @else
                    <div class="mt-4 space-y-2">
                        @foreach ($recentOffers as $offer)
                            <a href="{{ route('panel.sessions.show', $offer->chat_session_id) }}" class="flex items-center justify-between rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] px-4 py-3 transition hover:border-brand-500/30">
                                <div class="min-w-0">
                                    <p class="truncate text-sm text-[var(--text)]">
                                        Oturum #{{ $offer->chat_session_id }} —
                                        {{ $offer->created_at->format('d.m.Y H:i') }}
                                    </p>
                                    @if ($offer->email_status === 'failed' && $offer->error_message)
                                        <p class="mt-0.5 truncate text-xs text-rose-500">{{ $offer->error_message }}</p>
                                    @endif
                                </div>
                                <span class="ms-4 shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses[$offer->email_status] ?? 'bg-[var(--card2)] text-[var(--muted)]' }}">
                                    {{ $statusLabels[$offer->email_status] ?? $offer->email_status }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
