<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Süperadmin Paneli</h2>
        <p class="text-xs text-[var(--muted)]">Platform genelinde özet</p>
    </x-slot>

    <div class="space-y-6">
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @include('partials.report-date-filter')
        </section>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                <p class="text-xs font-medium text-[var(--muted)]">Toplam Hesap</p>
                <p class="mt-1 text-2xl font-bold text-[var(--text)]">{{ $summary['total_accounts'] }}</p>
            </div>
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                <p class="text-xs font-medium text-[var(--muted)]">Toplam Bot</p>
                <p class="mt-1 text-2xl font-bold text-[var(--text)]">{{ $summary['total_bots'] }}</p>
            </div>
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                <p class="text-xs font-medium text-[var(--muted)]">Seçili Aralıkta Oturum</p>
                <p class="mt-1 text-2xl font-bold text-[var(--text)]">{{ $summary['sessions_in_range'] }}</p>
            </div>
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                <p class="text-xs font-medium text-[var(--muted)]">Genel Dönüşüm Oranı</p>
                <p class="mt-1 text-2xl font-bold text-[var(--text)]">{{ $summary['completion_rate'] !== null ? $summary['completion_rate'].'%' : '—' }}</p>
            </div>
        </section>

        {{-- Faz 2.7: teklif üretiminin Claude maliyeti (tarih filtresinden bağımsız: bugün / bu ay). --}}
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6" data-testid="ai-cost-card">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Claude Maliyeti (teklif üretimi)</h2>
                <p class="text-xs text-[var(--muted)]">USD, liste fiyatlarıyla tahmini</p>
            </div>
            <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-[var(--muted)]">Bugün</dt>
                    <dd class="mt-1 text-2xl font-bold text-[var(--text)]">${{ number_format($aiCost['today_usd'], 2) }}</dd>
                    <dd class="text-xs text-[var(--muted)]">{{ $aiCost['today_offers'] }} teklif</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-[var(--muted)]">Bu ay</dt>
                    <dd class="mt-1 text-2xl font-bold text-[var(--text)]">${{ number_format($aiCost['month_usd'], 2) }}</dd>
                    <dd class="text-xs text-[var(--muted)]">{{ $aiCost['month_offers'] }} teklif · {{ number_format($aiCost['month_input_tokens']) }} girdi / {{ number_format($aiCost['month_output_tokens']) }} çıktı token</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-[var(--muted)]">Teklif başına (bu ay)</dt>
                    <dd class="mt-1 text-2xl font-bold text-[var(--text)]">{{ $aiCost['month_avg_usd'] !== null ? '$'.number_format($aiCost['month_avg_usd'], 4) : '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Günlük Yeni Oturum Trendi</h2>
            <div class="mt-4 h-64">
                <canvas id="trendChart"></canvas>
            </div>
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">En Aktif 5 Hesap</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--border-subtle)] text-xs uppercase tracking-wider text-[var(--muted)]">
                            <th class="px-4 py-3 font-semibold">Şirket</th>
                            <th class="px-4 py-3 text-right font-semibold">Seçili Aralıkta Oturum</th>
                            <th class="px-4 py-3 text-right font-semibold">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border-subtle)]">
                        @forelse ($topClients as $client)
                            <tr class="hover:bg-[var(--page)]">
                                <td class="px-4 py-3 font-medium text-[var(--text)]">{{ $client->company_name }}</td>
                                <td class="px-4 py-3 text-right text-[var(--text)]">{{ $client->sessions_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($bot = $client->bots()->first())
                                        <a href="{{ route('bots.edit', $bot) }}" title="Bot Ayarları"
                                            class="rounded-lg p-2 text-[var(--muted)] transition hover:bg-[var(--card2)] hover:text-[var(--accent-strong)]">
                                            <i data-lucide="bot" class="h-4 w-4"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-12 text-center text-sm text-[var(--muted)]">Henüz veri yok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <p class="text-sm text-[var(--text)]">
                Tüm hesapları ve bot'ları
                <a href="{{ route('superadmin.accounts.index') }}" class="font-semibold text-[var(--accent-strong)] hover:underline">Hesaplar</a>
                ekranından görüntüleyebilirsiniz.
            </p>
        </section>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const isDarkTheme = document.documentElement.classList.contains('dark');
        Chart.defaults.color = isDarkTheme ? '#94a3b8' : '#64748b';
        Chart.defaults.borderColor = isDarkTheme ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.08)';

        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: {!! json_encode($trend->pluck('date')->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d.m')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
                datasets: [{
                    data: {!! json_encode($trend->pluck('count'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
                    borderColor: '#7c5cfc',
                    backgroundColor: 'rgba(124, 92, 252, 0.15)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 0,
                }],
            },
            options: {
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    </script>
    @endpush
</x-app-layout>
