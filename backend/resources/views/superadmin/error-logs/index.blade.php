@php
    $levelStyles = [
        'EMERGENCY' => 'bg-rose-500/15 text-rose-400',
        'ALERT' => 'bg-rose-500/15 text-rose-400',
        'CRITICAL' => 'bg-rose-500/15 text-rose-400',
        'ERROR' => 'bg-rose-500/15 text-rose-400',
        'WARNING' => 'bg-amber-500/15 text-amber-400',
        'NOTICE' => 'bg-sky-500/15 text-sky-400',
        'INFO' => 'bg-sky-500/15 text-sky-400',
        'DEBUG' => 'bg-[var(--card2)] text-[var(--muted)]',
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold text-[var(--text)]">Hata Logları</h2>
            <p class="text-xs text-[var(--muted)]">storage/logs altındaki uygulama log dosyaları</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @if (empty($files))
                <p class="text-sm text-[var(--muted)]">Henüz bir log dosyası oluşmamış.</p>
            @else
                <form method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <select name="file" onchange="this.form.submit()"
                        class="rounded-xl border-[var(--border-subtle)] bg-[var(--page)] text-sm text-[var(--text)] focus:border-brand-500 focus:ring-brand-500">
                        @foreach ($files as $file)
                            <option value="{{ $file['filename'] }}" @selected($selectedFile === $file['filename'])>
                                {{ $file['filename'] }} ({{ number_format($file['size'] / 1024, 0) }} KB — {{ $file['modified']->format('d.m.Y H:i') }})
                            </option>
                        @endforeach
                    </select>
                    <select name="level" onchange="this.form.submit()"
                        class="rounded-xl border-[var(--border-subtle)] bg-[var(--page)] text-sm text-[var(--text)] focus:border-brand-500 focus:ring-brand-500">
                        <option value="" @selected(! $level)>Tüm seviyeler</option>
                        @foreach (['EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR', 'WARNING', 'NOTICE', 'INFO', 'DEBUG'] as $lvl)
                            <option value="{{ $lvl }}" @selected(strtoupper((string) $level) === $lvl)>{{ ucfirst(strtolower($lvl)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                        <i data-lucide="filter" class="h-4 w-4"></i> Filtrele
                    </button>

                    @if ($selectedFile)
                        <form action="{{ route('superadmin.error-logs.clear') }}" method="POST" class="sm:ml-auto"
                            onsubmit="return confirm('{{ $selectedFile }} dosyasındaki tüm log kayıtları silinsin mi? Bu işlem geri alınamaz.');">
                            @csrf
                            <input type="hidden" name="file" value="{{ $selectedFile }}">
                            <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-medium text-rose-500 transition hover:bg-rose-500/10">
                                <i data-lucide="trash-2" class="h-4 w-4"></i> Logu Temizle
                            </button>
                        </form>
                    @endif
                </form>

                <div class="space-y-2">
                    @forelse ($entries as $entry)
                        <details class="group rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] p-3.5">
                            <summary class="flex cursor-pointer list-none items-start gap-3">
                                <i data-lucide="chevron-right" class="mt-0.5 h-4 w-4 shrink-0 text-[var(--muted)] transition-transform group-open:rotate-90"></i>
                                <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $levelStyles[strtoupper($entry['level'])] ?? 'bg-[var(--card2)] text-[var(--muted)]' }}">
                                    {{ strtoupper($entry['level']) }}
                                </span>
                                <span class="shrink-0 text-xs text-[var(--muted)]">{{ $entry['timestamp']->format('d.m.Y H:i:s') }}</span>
                                <span class="min-w-0 flex-1 truncate text-sm text-[var(--text)]">{{ $entry['message'] }}</span>
                            </summary>
                            <pre class="mt-3 max-h-96 overflow-auto rounded-lg bg-[var(--card2)] p-3 text-xs leading-relaxed text-[var(--muted)]">{{ $entry['body'] }}</pre>
                        </details>
                    @empty
                        <p class="py-12 text-center text-sm text-[var(--muted)]">Bu dosyada / filtrede kayıt bulunamadı.</p>
                    @endforelse
                </div>

                @if ($entries->hasPages())
                    <div class="mt-4 border-t border-[var(--border-subtle)] pt-4">
                        {{ $entries->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
