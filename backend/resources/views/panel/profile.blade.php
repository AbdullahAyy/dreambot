<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">İşletme Profili</h2>
        <p class="text-xs text-[var(--muted)]">AI'ya aktarılacak bilgiler</p>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        @include('panel._profile-form', ['client' => $client, 'onboarding' => $onboarding])
    </div>
</x-app-layout>
