@props(['current'])

<div class="mb-6 max-w-xl">
    <div class="flex items-center gap-2">
        <span class="h-1.5 flex-1 rounded-full {{ $current >= 1 ? 'bg-brand-500' : 'bg-[var(--card2)]' }}"></span>
        <span class="h-1.5 flex-1 rounded-full {{ $current >= 2 ? 'bg-brand-500' : 'bg-[var(--card2)]' }}"></span>
    </div>
    <div class="mt-2 flex items-center justify-between text-xs font-medium">
        <span class="flex items-center gap-1 {{ $current === 1 ? 'text-[var(--text)]' : 'text-[var(--muted)]' }}">
            @if ($current > 1)
                <i data-lucide="check-circle-2" class="h-3.5 w-3.5 text-brand-500"></i>
            @endif
            1/2 · İşletme Bilgileri
        </span>
        <span class="{{ $current === 2 ? 'text-[var(--text)]' : 'text-[var(--muted)]' }}">
            2/2 · Abonelik Planı
        </span>
    </div>
</div>
