<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Yeni Paket</h2>
    </x-slot>

    <div class="space-y-6 max-w-2xl">
        <a href="{{ route('panel.packages.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[var(--muted)] transition hover:text-brand-600">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Paket listesine dön
        </a>

        <form method="POST" action="{{ route('panel.packages.store') }}">
            @csrf
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                @include('panel.packages._form', ['package' => null])
            </section>

            <div class="mt-4 flex justify-end gap-3 rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-4">
                <a href="{{ route('panel.packages.index') }}" class="inline-flex items-center justify-center rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:text-[var(--text)]">Vazgeç</a>
                <x-primary-button>Paketi Oluştur</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
