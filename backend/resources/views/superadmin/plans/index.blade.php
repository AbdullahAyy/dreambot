<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-semibold text-[var(--text)]">Planlar</h2>
                <p class="text-xs text-[var(--muted)]">Ajansların abone olabileceği aylık/yıllık fiyat planları</p>
            </div>
            <a href="{{ route('superadmin.plans.create') }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                <i data-lucide="plus" class="h-4 w-4"></i> Yeni Plan
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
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

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @if ($plans->isEmpty())
                <p class="text-sm text-[var(--muted)]">Henüz plan tanımlanmadı.</p>
            @else
                <div class="space-y-2">
                    @foreach ($plans as $plan)
                        <div class="flex items-start justify-between rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] px-4 py-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-[var(--text)]">{{ $plan->name }}</p>
                                    @unless ($plan->is_active)
                                        <span class="rounded-full bg-[var(--card2)] px-2 py-0.5 text-xs font-semibold text-[var(--muted)]">Pasif</span>
                                    @endunless
                                    <span class="rounded-full bg-brand-500/10 px-2 py-0.5 text-xs font-semibold text-[var(--accent-strong)]">
                                        {{ number_format((float) $plan->monthly_price, 0, ',', '.') }}₺/ay
                                    </span>
                                    <span class="rounded-full bg-brand-500/10 px-2 py-0.5 text-xs font-semibold text-[var(--accent-strong)]">
                                        {{ number_format((float) $plan->yearly_price, 0, ',', '.') }}₺/yıl
                                    </span>
                                </div>
                                @if ($plan->features)
                                    <p class="mt-1 text-xs text-[var(--muted)]">Özellikler: {{ implode(', ', $plan->features) }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <a href="{{ route('superadmin.plans.edit', $plan) }}" title="Düzenle"
                                    class="rounded-lg p-2 text-[var(--muted)] transition hover:bg-[var(--card2)] hover:text-brand-600">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <form action="{{ route('superadmin.plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('Bu plan silinsin mi?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Sil" class="rounded-lg p-2 text-[var(--muted)] transition hover:bg-rose-500/10 hover:text-rose-500">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
