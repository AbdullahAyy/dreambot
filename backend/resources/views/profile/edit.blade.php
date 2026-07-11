<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="space-y-6 max-w-2xl">
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @include('profile.partials.update-avatar-form')
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @include('profile.partials.update-profile-information-form')
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @include('profile.partials.update-password-form')
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            @include('profile.partials.two-factor-form')
        </section>

        <section class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-6">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</x-app-layout>
