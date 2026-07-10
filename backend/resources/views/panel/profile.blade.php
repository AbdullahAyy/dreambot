@php
    $toneOptions = ['resmi' => 'Resmi', 'samimi' => 'Samimi', 'esprili' => 'Esprili', 'profesyonel' => 'Profesyonel'];
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">İşletme Profili</h2>
        <p class="text-xs text-[var(--muted)]">AI'ya aktarılacak bilgiler</p>
    </x-slot>

    <div class="space-y-6">
        @if ($onboarding)
            <x-onboarding-steps :current="1" />
        @endif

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

        <form method="POST" action="{{ route('panel.profile.update') }}"
            x-data="{ billingType: '{{ old('billing_type', $client->billing_type ?? 'individual') }}' }">
            @csrf
            @method('PATCH')

            <div class="grid gap-6 sm:grid-cols-2 items-stretch">
                <section class="flex flex-col rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6 space-y-4">
                    <div>
                        <h3 class="text-sm font-semibold text-[var(--text)]">Şirket Bilgileri</h3>
                        <p class="text-xs text-[var(--muted)]">AI'ya aktarılacak genel işletme bilgileri.</p>
                    </div>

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
                </section>

                <section class="flex flex-col rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6 space-y-4">
                    <div>
                        <h3 class="text-sm font-semibold text-[var(--text)]">Fatura Bilgileri</h3>
                        <p class="text-xs text-[var(--muted)]">Aboneliğiniz için düzenlenecek faturalarda kullanılacaktır.</p>
                    </div>

                    <div>
                        <x-input-label value="Mükellef Türü" />
                        <div class="mt-1 grid grid-cols-2 gap-1 rounded-xl bg-[var(--page)] p-1 text-sm font-medium">
                            <button type="button" @click="billingType = 'individual'"
                                :class="billingType === 'individual' ? 'bg-[var(--card)] text-[var(--text)] shadow-sm' : 'text-[var(--muted)] hover:text-[var(--text)]'"
                                class="w-full rounded-lg px-3 py-2 text-center transition">
                                Şahıs
                            </button>
                            <button type="button" @click="billingType = 'company'"
                                :class="billingType === 'company' ? 'bg-[var(--card)] text-[var(--text)] shadow-sm' : 'text-[var(--muted)] hover:text-[var(--text)]'"
                                class="w-full rounded-lg px-3 py-2 text-center transition">
                                Tüzel Kişi
                            </button>
                        </div>
                        <input type="hidden" name="billing_type" :value="billingType">
                        <x-input-error :messages="$errors->get('billing_type')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="legal_name" value="Resmi Unvan / Ad Soyad" />
                        <x-text-input id="legal_name" name="legal_name" type="text" class="mt-1 block w-full"
                            :value="old('legal_name', $client->legal_name)" required />
                        <x-input-error :messages="$errors->get('legal_name')" class="mt-1.5" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div :class="billingType === 'company' ? '' : 'sm:col-span-2'">
                            <label for="tax_number" class="mb-1.5 block text-xs font-semibold text-[var(--muted)]"
                                x-text="billingType === 'individual' ? 'TC Kimlik No' : 'Vergi No'"></label>
                            <x-text-input id="tax_number" name="tax_number" type="text" class="mt-1 block w-full"
                                inputmode="numeric" :value="old('tax_number', $client->tax_number)" required />
                            <x-input-error :messages="$errors->get('tax_number')" class="mt-1.5" />
                        </div>

                        <div x-show="billingType === 'company'" x-cloak>
                            <x-input-label for="tax_office" value="Vergi Dairesi" />
                            <x-text-input id="tax_office" name="tax_office" type="text" class="mt-1 block w-full"
                                :value="old('tax_office', $client->tax_office)" />
                            <x-input-error :messages="$errors->get('tax_office')" class="mt-1.5" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="billing_address" value="Fatura Adresi" />
                        <x-text-input id="billing_address" name="billing_address" type="text" class="mt-1 block w-full"
                            :value="old('billing_address', $client->billing_address)" required />
                        <x-input-error :messages="$errors->get('billing_address')" class="mt-1.5" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <x-input-label for="billing_city" value="İl" />
                            <x-text-input id="billing_city" name="billing_city" type="text" class="mt-1 block w-full"
                                :value="old('billing_city', $client->billing_city)" required />
                            <x-input-error :messages="$errors->get('billing_city')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="billing_district" value="İlçe" />
                            <x-text-input id="billing_district" name="billing_district" type="text" class="mt-1 block w-full"
                                :value="old('billing_district', $client->billing_district)" required />
                            <x-input-error :messages="$errors->get('billing_district')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="billing_postal_code" value="Posta Kodu" />
                            <x-text-input id="billing_postal_code" name="billing_postal_code" type="text" class="mt-1 block w-full"
                                inputmode="numeric" maxlength="5" :value="old('billing_postal_code', $client->billing_postal_code)" required />
                            <x-input-error :messages="$errors->get('billing_postal_code')" class="mt-1.5" />
                        </div>
                    </div>
                </section>
            </div>

            <div class="mt-6 flex items-center justify-between rounded-2xl bg-[var(--card)] px-6 py-4 shadow-sm shadow-black/10">
                <p class="text-xs text-[var(--muted)]">Değişiklikleriniz kaydedilene kadar uygulanmaz.</p>
                <x-primary-button>
                    <i data-lucide="save" class="h-4 w-4"></i> Kaydet
                </x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
