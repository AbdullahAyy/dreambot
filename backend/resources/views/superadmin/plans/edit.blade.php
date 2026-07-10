<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">{{ $plan->name }}</h2>
        <p class="text-xs text-[var(--muted)]">Planı düzenleyin</p>
    </x-slot>

    <div class="space-y-6 max-w-2xl">
        <a href="{{ route('superadmin.plans.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[var(--muted)] transition hover:text-brand-600">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Plan listesine dön
        </a>

        <form method="POST" action="{{ route('superadmin.plans.update', $plan) }}">
            @csrf
            @method('PUT')
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                @include('superadmin.plans._form')
            </section>

            <div class="mt-4 flex justify-end gap-3 rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-4">
                <a href="{{ route('superadmin.plans.index') }}" class="inline-flex items-center justify-center rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:text-[var(--text)]">Vazgeç</a>
                <x-primary-button>Kaydet</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
