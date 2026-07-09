<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Yeni Süperadmin</h2>
    </x-slot>

    <div class="space-y-6 max-w-2xl">
        <a href="{{ route('superadmin.users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[var(--muted)] transition hover:text-brand-600">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kullanıcı listesine dön
        </a>

        <form method="POST" action="{{ route('superadmin.users.store') }}">
            @csrf
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6 space-y-4">
                <div>
                    <x-input-label for="name" value="Ad Soyad" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="email" value="E-posta" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required autocomplete="username" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="password" value="Şifre" />
                    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" value="Şifre (Tekrar)" />
                    <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
                </div>
            </section>

            <div class="mt-4 flex justify-end gap-3 rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-4">
                <a href="{{ route('superadmin.users.index') }}" class="inline-flex items-center justify-center rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:text-[var(--text)]">Vazgeç</a>
                <x-primary-button>Süperadmin Oluştur</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
