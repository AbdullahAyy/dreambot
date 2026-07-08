<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Site Ayarları</h2>
        <p class="text-xs text-[var(--muted)]">Platform genelinde marka ve SEO ayarları</p>
    </x-slot>

    <div class="space-y-6" x-data="{
        assets: {
            favicon: { preview: {{ Illuminate\Support\Js::from($settings->favicon_url) }}, remove: false },
            logo: { preview: {{ Illuminate\Support\Js::from($settings->logo_url) }}, remove: false },
            og_image: { preview: {{ Illuminate\Support\Js::from($settings->og_image_url) }}, remove: false },
        },
        onFileChange(key, event) {
            const file = event.target.files[0];
            if (file) {
                this.assets[key].preview = URL.createObjectURL(file);
                this.assets[key].remove = false;
            }
        },
        clearAsset(key, refName) {
            this.assets[key].preview = '';
            this.assets[key].remove = true;
            this.$refs[refName].value = '';
        },
    }">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('superadmin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">Genel / SEO</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Bu alanlar site başlığında, arama motoru sonuçlarında ve sosyal medya paylaşımlarında kullanılır.</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <x-input-label for="site_name" value="Site Adı" />
                        <x-text-input id="site_name" name="site_name" class="block w-full" :value="old('site_name', $settings->site_name)" placeholder="{{ config('app.name') }}" />
                        <p class="mt-1 text-xs text-[var(--muted)]">Panelde ve sekme başlığında görünür. Boş bırakılırsa "{{ config('app.name') }}" kullanılır.</p>
                        <x-input-error :messages="$errors->get('site_name')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="meta_title" value="Meta Title (SEO başlığı)" />
                        <x-text-input id="meta_title" name="meta_title" class="block w-full" :value="old('meta_title', $settings->meta_title)" placeholder="Site Adı" />
                        <p class="mt-1 text-xs text-[var(--muted)]">Arama motoru sonuçlarındaki başlık. Boş bırakılırsa Site Adı kullanılır.</p>
                        <x-input-error :messages="$errors->get('meta_title')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="meta_description" value="Meta Description (SEO açıklaması)" />
                        <textarea id="meta_description" name="meta_description" rows="3" maxlength="500"
                            class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old('meta_description', $settings->meta_description) }}</textarea>
                        <p class="mt-1 text-xs text-[var(--muted)]">Arama motoru sonuçlarında başlığın altında görünen kısa açıklama (150-160 karakter önerilir).</p>
                        <x-input-error :messages="$errors->get('meta_description')" class="mt-1.5" />
                    </div>
                </div>
            </section>

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">Favicon</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Tarayıcı sekmesinde görünen küçük ikon. Kare, ideal olarak 32×32 veya 64×64 piksel.</p>

                <div class="mt-4 flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-[var(--card2)]">
                        <template x-if="assets.favicon.preview">
                            <img :src="assets.favicon.preview" class="h-full w-full object-contain">
                        </template>
                        <template x-if="!assets.favicon.preview">
                            <i data-lucide="image" class="h-6 w-6 text-[var(--muted)]"></i>
                        </template>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="inline-flex w-fit cursor-pointer items-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                            <i data-lucide="upload" class="h-4 w-4"></i> Yükle
                            <input x-ref="faviconFileInput" name="favicon" type="file" accept="image/*" @change="onFileChange('favicon', $event)" class="hidden">
                        </label>
                        <button type="button" x-show="assets.favicon.preview" x-cloak @click="clearAsset('favicon', 'faviconFileInput')"
                            class="inline-flex w-fit items-center gap-2 rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:border-rose-500/40 hover:text-rose-400">
                            <i data-lucide="trash-2" class="h-4 w-4"></i> Kaldır
                        </button>
                    </div>
                </div>

                <input type="hidden" name="remove_favicon" :value="assets.favicon.remove ? '1' : '0'">
                <x-input-error :messages="$errors->get('favicon')" class="mt-2" />
            </section>

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">Logo</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Panel kenar çubuğunda gösterilir. Boş bırakılırsa mevcut ikon/isim kullanılmaya devam eder.</p>

                <div class="mt-4 flex items-center gap-4">
                    <div class="flex h-14 w-32 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-[var(--card2)]">
                        <template x-if="assets.logo.preview">
                            <img :src="assets.logo.preview" class="h-full w-full object-contain">
                        </template>
                        <template x-if="!assets.logo.preview">
                            <i data-lucide="image" class="h-6 w-6 text-[var(--muted)]"></i>
                        </template>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="inline-flex w-fit cursor-pointer items-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                            <i data-lucide="upload" class="h-4 w-4"></i> Yükle
                            <input x-ref="logoFileInput" name="logo" type="file" accept="image/*" @change="onFileChange('logo', $event)" class="hidden">
                        </label>
                        <button type="button" x-show="assets.logo.preview" x-cloak @click="clearAsset('logo', 'logoFileInput')"
                            class="inline-flex w-fit items-center gap-2 rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:border-rose-500/40 hover:text-rose-400">
                            <i data-lucide="trash-2" class="h-4 w-4"></i> Kaldır
                        </button>
                    </div>
                </div>

                <input type="hidden" name="remove_logo" :value="assets.logo.remove ? '1' : '0'">
                <x-input-error :messages="$errors->get('logo')" class="mt-2" />
            </section>

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">Paylaşım Görseli (OG Image)</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Site bir linki WhatsApp/Twitter/LinkedIn gibi platformlarda paylaşıldığında gösterilen önizleme görseli. Geniş format önerilir (1200×630).</p>

                <div class="mt-4 flex items-center gap-4">
                    <div class="flex h-20 w-36 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-[var(--card2)]">
                        <template x-if="assets.og_image.preview">
                            <img :src="assets.og_image.preview" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!assets.og_image.preview">
                            <i data-lucide="image" class="h-6 w-6 text-[var(--muted)]"></i>
                        </template>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="inline-flex w-fit cursor-pointer items-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                            <i data-lucide="upload" class="h-4 w-4"></i> Yükle
                            <input x-ref="ogImageFileInput" name="og_image" type="file" accept="image/*" @change="onFileChange('og_image', $event)" class="hidden">
                        </label>
                        <button type="button" x-show="assets.og_image.preview" x-cloak @click="clearAsset('og_image', 'ogImageFileInput')"
                            class="inline-flex w-fit items-center gap-2 rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:border-rose-500/40 hover:text-rose-400">
                            <i data-lucide="trash-2" class="h-4 w-4"></i> Kaldır
                        </button>
                    </div>
                </div>

                <input type="hidden" name="remove_og_image" :value="assets.og_image.remove ? '1' : '0'">
                <x-input-error :messages="$errors->get('og_image')" class="mt-2" />
            </section>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                    <i data-lucide="save" class="h-4 w-4"></i> Kaydet
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
