@php
    $toneOptions = ['resmi' => 'Resmi', 'samimi' => 'Samimi', 'esprili' => 'Esprili', 'profesyonel' => 'Profesyonel'];
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">İşletme Profili</h2>
        <p class="text-xs text-[var(--muted)]">AI'ya aktarılacak bilgiler</p>
    </x-slot>

    <div class="space-y-6 max-w-2xl">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <section class="rounded-2xl border border-brand-500/20 bg-brand-500/10 p-5">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--card)] text-brand-500">
                    <i data-lucide="sparkles" class="h-[18px] w-[18px]"></i>
                </span>
                <p class="text-sm leading-relaxed text-[var(--text)]">
                    Buradaki bilgiler, ziyaretçilere otomatik teklif hazırlarken yapay zekaya aktarılır.
                    Ne kadar detaylı yazarsanız, teklifler o kadar isabetli olur.
                    @if (Route::has('panel.packages.index'))
                        Paketlerinizi <a href="{{ route('panel.packages.index') }}" class="font-semibold text-[var(--accent-strong)] hover:underline">Paketler</a> ekranından yönetebilirsiniz.
                    @endif
                </p>
            </div>
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <form method="POST" action="{{ route('panel.profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <x-input-label for="company_name" value="Şirket Adı" />
                    <x-text-input id="company_name" name="company_name" type="text" class="mt-1 block w-full"
                        :value="old('company_name', $client->company_name)" required />
                    <x-input-error :messages="$errors->get('company_name')" class="mt-1.5" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="website_url" value="Web Sitesi" />
                        <x-text-input id="website_url" name="website_url" type="url" class="mt-1 block w-full"
                            placeholder="https://ornek.com" :value="old('website_url', $client->website_url)" />
                        <x-input-error :messages="$errors->get('website_url')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="sector" value="Sektör" />
                        <x-text-input id="sector" name="sector" type="text" class="mt-1 block w-full"
                            :value="old('sector', $client->sector)" />
                        <x-input-error :messages="$errors->get('sector')" class="mt-1.5" />
                    </div>
                </div>

                <div>
                    <x-input-label for="description" value="İş Tanımı ve Hizmet Detayları" />
                    <textarea id="description" name="description" rows="5"
                        class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old('description', $client->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="ai_tone" value="Ton / Üslup Tercihi" />
                    <select id="ai_tone" name="ai_tone" class="w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        <option value="">Seçiniz</option>
                        @foreach ($toneOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('ai_tone', $client->ai_tone) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('ai_tone')" class="mt-1.5" />
                </div>

                <div class="flex justify-end pt-2">
                    <x-primary-button>Kaydet</x-primary-button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
