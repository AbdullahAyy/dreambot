<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-[var(--text)]">Oturumlar</h2>
                <p class="text-xs text-[var(--muted)]">Ziyaretçi sohbet oturumlarının tamamı — soru cevapları, oluşturulan teklif ve e-posta durumu</p>
            </div>
            @if ($bot)
                <a href="{{ route('panel.sessions.export.excel') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--page)]">
                    <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Excel Olarak İndir
                </a>
            @endif
        </div>
    </x-slot>

    @php
        $statusLabels = ['open' => 'Devam Ediyor', 'completed' => 'Tamamlandı', 'abandoned' => 'Yarıda Bırakıldı'];
        $statusClasses = [
            'open' => 'bg-amber-500/10 text-amber-400',
            'completed' => 'bg-emerald-500/10 text-emerald-400',
            'abandoned' => 'bg-rose-500/10 text-rose-400',
        ];
        $offerLabels = ['queued' => 'Gönderiliyor', 'sent' => 'Gönderildi', 'failed' => 'Gönderilemedi'];
        $offerClasses = [
            'queued' => 'bg-amber-500/10 text-amber-400',
            'sent' => 'bg-emerald-500/10 text-emerald-400',
            'failed' => 'bg-rose-500/10 text-rose-400',
        ];
    @endphp

    <div class="space-y-6">
        @if (! $bot)
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <p class="text-sm text-[var(--muted)]">Bot bilgisi bulunamadı, lütfen destek ile iletişime geçin.</p>
            </section>
        @else
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-[var(--border-subtle)] text-xs uppercase tracking-wider text-[var(--muted)]">
                                <th class="px-4 py-3 font-semibold">Oturum</th>
                                <th class="px-4 py-3 font-semibold">Durum</th>
                                <th class="px-4 py-3 font-semibold">Başlangıç</th>
                                <th class="px-4 py-3 font-semibold">Cevaplanan Soru</th>
                                <th class="px-4 py-3 font-semibold">Teklif E-postası</th>
                                <th class="px-4 py-3 text-right font-semibold">İşlem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--border-subtle)]">
                            @forelse ($sessions as $session)
                                @php $totalQuestions = $session->flow?->questions?->count() ?? 0; @endphp
                                <tr class="hover:bg-[var(--page)]">
                                    <td class="px-4 py-3 font-medium text-[var(--text)]">#{{ $session->id }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$session->status] ?? 'bg-[var(--card2)] text-[var(--muted)]' }}">
                                            {{ $statusLabels[$session->status] ?? $session->status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-[var(--muted)]">{{ $session->started_at?->format('d.m.Y H:i') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-[var(--text)]">{{ $session->answers_count }}{{ $totalQuestions ? '/'.$totalQuestions : '' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($session->offer)
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $offerClasses[$session->offer->email_status] ?? 'bg-[var(--card2)] text-[var(--muted)]' }}">
                                                {{ $offerLabels[$session->offer->email_status] ?? $session->offer->email_status }}
                                            </span>
                                        @else
                                            <span class="text-xs text-[var(--muted)]">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('panel.sessions.show', $session) }}" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-400 hover:bg-brand-500/10">
                                            Detay <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-sm text-[var(--muted)]">Henüz bir oturum yok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($sessions->hasPages())
                    <div class="mt-4 flex items-center justify-between border-t border-[var(--border-subtle)] pt-4">
                        <p class="text-xs text-[var(--muted)]">Sayfa {{ $sessions->currentPage() }} / {{ $sessions->lastPage() }}</p>
                        <div class="flex gap-2">
                            <a href="{{ $sessions->onFirstPage() ? '#' : $sessions->previousPageUrl() }}"
                                class="inline-flex items-center rounded-lg border border-[var(--border-subtle)] px-3 py-1.5 text-xs font-semibold text-[var(--text)] transition hover:bg-[var(--page)] {{ $sessions->onFirstPage() ? 'pointer-events-none opacity-40' : '' }}">
                                Önceki
                            </a>
                            <a href="{{ $sessions->hasMorePages() ? $sessions->nextPageUrl() : '#' }}"
                                class="inline-flex items-center rounded-lg border border-[var(--border-subtle)] px-3 py-1.5 text-xs font-semibold text-[var(--text)] transition hover:bg-[var(--page)] {{ $sessions->hasMorePages() ? '' : 'pointer-events-none opacity-40' }}">
                                Sonraki
                            </a>
                        </div>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>
