{{-- Rapor sayfaları için ortak tarih aralığı filtresi. Mevcut route'a GET ile submit eder. --}}
<form method="GET" class="flex flex-wrap items-end gap-3">
    <div>
        <label for="from" class="block text-xs font-medium text-[var(--muted)]">Başlangıç</label>
        <input type="date" id="from" name="from" value="{{ $from->format('Y-m-d') }}"
            class="mt-1 rounded-xl border-[var(--border-subtle)] bg-[var(--page)] text-sm text-[var(--text)] focus:border-brand-500 focus:ring-brand-500">
    </div>
    <div>
        <label for="to" class="block text-xs font-medium text-[var(--muted)]">Bitiş</label>
        <input type="date" id="to" name="to" value="{{ $to->format('Y-m-d') }}"
            class="mt-1 rounded-xl border-[var(--border-subtle)] bg-[var(--page)] text-sm text-[var(--text)] focus:border-brand-500 focus:ring-brand-500">
    </div>
    <button type="submit"
        class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
        <i data-lucide="filter" class="h-4 w-4"></i> Filtrele
    </button>
</form>
