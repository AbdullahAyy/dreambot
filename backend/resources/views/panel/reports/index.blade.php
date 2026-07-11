<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-[var(--text)]">Raporlar</h2>
                <p class="text-xs text-[var(--muted)]">Botunuzun huni performansı ve soru bazlı detaylar</p>
            </div>
            @if ($bot)
                <div class="flex items-center gap-2">
                    <a href="{{ route('panel.reports.export.pdf', request()->query()) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--page)]">
                        <i data-lucide="file-down" class="h-4 w-4"></i> PDF
                    </a>
                    <a href="{{ route('panel.reports.export.excel', request()->query()) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--page)]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Excel
                    </a>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @include('partials.report-date-filter')
        </section>

        @if (! $bot)
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <p class="text-sm text-[var(--muted)]">Bot bilgisi bulunamadı, lütfen destek ile iletişime geçin.</p>
            </section>
        @else
            <section class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ([
                    ['label' => 'Site Ziyareti', 'value' => $summary['site_visits']],
                    ['label' => 'Widget Açılma', 'value' => $summary['widget_opened']],
                    ['label' => 'Tamamlanan', 'value' => $summary['completed']],
                    ['label' => 'Terk Edilen', 'value' => $summary['abandoned']],
                    ['label' => 'Tamamlanma Oranı', 'value' => $summary['completion_rate'] !== null ? $summary['completion_rate'].'%' : '—'],
                ] as $stat)
                    <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-4">
                        <p class="text-xs font-medium text-[var(--muted)]">{{ $stat['label'] }}</p>
                        <p class="mt-1 text-xl font-bold text-[var(--text)]">{{ $stat['value'] }}</p>
                    </div>
                @endforeach
            </section>

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Huni</h2>
                <div class="mt-4 h-64">
                    <canvas id="funnelChart"></canvas>
                </div>
            </section>

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Soru Bazlı Bırakma Oranı</h2>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-[var(--border-subtle)] text-xs uppercase tracking-wider text-[var(--muted)]">
                                <th class="px-4 py-3 font-semibold">Soru</th>
                                <th class="px-4 py-3 text-right font-semibold">Ulaşan</th>
                                <th class="px-4 py-3 text-right font-semibold">Cevaplayan</th>
                                <th class="px-4 py-3 text-right font-semibold">Burada Terk Eden</th>
                                <th class="px-4 py-3 text-right font-semibold">Terk Oranı</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--border-subtle)]">
                            @forelse ($questionFunnel as $row)
                                <tr class="hover:bg-[var(--page)]">
                                    <td class="px-4 py-3 font-medium text-[var(--text)]">{{ $row['question_text'] }}</td>
                                    <td class="px-4 py-3 text-right text-[var(--text)]">{{ $row['reached'] }}</td>
                                    <td class="px-4 py-3 text-right text-[var(--text)]">{{ $row['answered'] }}</td>
                                    <td class="px-4 py-3 text-right text-[var(--text)]">{{ $row['dropped'] }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <span class="inline-flex items-center rounded-full bg-rose-500/10 px-2.5 py-1 text-xs font-semibold text-rose-400">
                                            {{ $row['drop_rate'] !== null ? $row['drop_rate'].'%' : '—' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-sm text-[var(--muted)]">Bu bot için henüz bir soru akışı yok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($answerDistributions->isNotEmpty())
                <section class="grid gap-4 sm:grid-cols-2">
                    @foreach ($answerDistributions as $item)
                        <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ $item['question']->question_text }}</h2>
                            <div class="mt-4 h-56">
                                <canvas class="answer-distribution-chart" data-labels="{{ $item['distribution']->keys()->toJson() }}" data-values="{{ $item['distribution']->values()->toJson() }}"></canvas>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif

            @push('scripts')
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                const isDarkTheme = document.documentElement.classList.contains('dark');
                Chart.defaults.color = isDarkTheme ? '#94a3b8' : '#64748b';
                Chart.defaults.borderColor = isDarkTheme ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.08)';

                new Chart(document.getElementById('funnelChart'), {
                    type: 'bar',
                    data: {
                        labels: ['Site Ziyareti', 'Widget Açılma', 'Tamamlanan'],
                        datasets: [{
                            data: [
                                {{ $summary['site_visits'] }},
                                {{ $summary['widget_opened'] }},
                                {{ $summary['completed'] }},
                            ],
                            backgroundColor: ['#5cf0fc', '#9b7dff', '#7c5cfc'],
                        }],
                    },
                    options: {
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                    },
                });

                document.querySelectorAll('.answer-distribution-chart').forEach((canvas) => {
                    new Chart(canvas, {
                        type: 'pie',
                        data: {
                            labels: JSON.parse(canvas.dataset.labels),
                            datasets: [{
                                data: JSON.parse(canvas.dataset.values),
                                backgroundColor: ['#7c5cfc', '#5cf0fc', '#fc5c7d', '#22d3a5', '#f9c74f', '#9b7dff'],
                            }],
                        },
                        options: {
                            plugins: { legend: { position: 'bottom' } },
                        },
                    });
                });
            </script>
        @endpush
    @endif
    </div>
</x-app-layout>
