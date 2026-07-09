<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold text-[var(--text)]">Çeviriler</h2>
            <p class="text-xs text-[var(--muted)]">Widget'ın sabit arayüz metinlerinin Türkçe/İngilizce karşılıkları. Ziyaretçinin tarayıcı dili Türkçe değilse İngilizce metin gösterilir; İngilizce alanı boş bırakılırsa Türkçe metin kullanılır.</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('superadmin.translations.update') }}">
            @csrf
            @method('PUT')

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <div class="space-y-5">
                    @foreach ($translations as $translation)
                        <div class="rounded-xl border border-[var(--border-subtle)] p-4">
                            <p class="text-sm font-medium text-[var(--text)]">{{ $translation->description ?? $translation->key }}</p>
                            <p class="mt-0.5 font-mono text-xs text-[var(--muted)]">{{ $translation->key }}</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <x-input-label value="Türkçe" />
                                    <textarea name="translations[{{ $translation->id }}][tr]" rows="2" required
                                        class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old("translations.{$translation->id}.tr", $translation->tr) }}</textarea>
                                    <x-input-error :messages="$errors->get('translations.'.$translation->id.'.tr')" class="mt-1.5" />
                                </div>
                                <div>
                                    <x-input-label value="İngilizce" />
                                    <textarea name="translations[{{ $translation->id }}][en]" rows="2"
                                        placeholder="Boş bırakılırsa Türkçe metin kullanılır"
                                        class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old("translations.{$translation->id}.en", $translation->en) }}</textarea>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 flex justify-end">
                    <x-primary-button>Kaydet</x-primary-button>
                </div>
            </section>
        </form>
    </div>
</x-app-layout>
