<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-semibold text-[var(--text)]">Paketler</h2>
                <p class="text-xs text-[var(--muted)]">Sunduğunuz hizmet paketleri ve fiyatları</p>
            </div>
            <a href="{{ route('panel.packages.create') }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                <i data-lucide="plus" class="h-4 w-4"></i> Yeni Paket
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @if ($packages->isEmpty())
                <p class="text-sm text-[var(--muted)]">
                    Henüz paket eklenmedi. Paketleriniz ne kadar detaylı olursa, AI o kadar isabetli teklif üretir.
                </p>
            @else
                <div class="space-y-2">
                    @foreach ($packages as $package)
                        <div class="flex items-start justify-between rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] px-4 py-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-[var(--text)]">{{ $package->name }}</p>
                                    <span class="rounded-full bg-brand-500/10 px-2 py-0.5 text-xs font-semibold text-[var(--accent-strong)]">
                                        {{ number_format((float) $package->price, 2, ',', '.') }}₺
                                        {{ ['fixed' => '', 'starting_from' => "'den itibaren", 'monthly' => '/ay'][$package->price_type] }}
                                    </span>
                                </div>
                                @if ($package->description)
                                    <p class="mt-1 text-sm text-[var(--muted)]">{{ $package->description }}</p>
                                @endif
                                @if ($package->features)
                                    <p class="mt-1 text-xs text-[var(--muted)]">Özellikler: {{ implode(', ', $package->features) }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <a href="{{ route('panel.packages.edit', $package) }}" title="Düzenle"
                                    class="rounded-lg p-2 text-[var(--muted)] transition hover:bg-[var(--card2)] hover:text-brand-600">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <form action="{{ route('panel.packages.destroy', $package) }}" method="POST" onsubmit="return confirm('Bu paket silinsin mi?');">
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
