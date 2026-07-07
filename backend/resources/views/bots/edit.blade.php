<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">{{ $bot->name }}</h2>
        <p class="text-xs text-[var(--muted)]">Bot Ayarları</p>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2"
            x-data="{
                themeColor: '{{ old('theme_color', $bot->theme_color ?? '#7c5cfc') }}',
                welcomeMessage: {{ Illuminate\Support\Js::from(old('welcome_message', $bot->welcome_message ?? '')) }},
                mascotPreview: '{{ $bot->mascot_image ? Storage::url($bot->mascot_image) : '' }}',
                onMascotChange(event) {
                    const file = event.target.files[0];
                    if (file) this.mascotPreview = URL.createObjectURL(file);
                }
            }">

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">Genel Ayarlar</h2>

                <form method="POST" action="{{ route('bots.update', $bot) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="name" value="Bot Adı" />
                        <x-text-input id="name" name="name" class="block w-full" :value="old('name', $bot->name)" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="domain" value="Yayınlanacağı Domain" />
                        <x-text-input id="domain" name="domain" class="block w-full" :value="old('domain', $bot->domain)" />
                        <x-input-error :messages="$errors->get('domain')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="theme_color" value="Tema Rengi" />
                        <input id="theme_color" name="theme_color" type="color" x-model="themeColor" class="block h-10 w-20 rounded-lg border border-[var(--border-subtle)] p-1">
                        <x-input-error :messages="$errors->get('theme_color')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="welcome_message" value="Karşılama Mesajı" />
                        <textarea id="welcome_message" name="welcome_message" rows="3" x-model="welcomeMessage"
                            class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                        <x-input-error :messages="$errors->get('welcome_message')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="mascot_image" value="Maskot Görseli" />
                        <input id="mascot_image" name="mascot_image" type="file" accept="image/*" @change="onMascotChange"
                            class="mt-1 block w-full text-sm text-[var(--muted)] file:mr-3 file:rounded-lg file:border-0 file:bg-[var(--overlay-soft)] file:px-3 file:py-2 file:text-sm file:font-medium file:text-[var(--text)] hover:file:bg-[var(--overlay-strong)]">
                        <x-input-error :messages="$errors->get('mascot_image')" class="mt-1.5" />
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-[var(--text)]">
                        <input id="is_active" name="is_active" type="checkbox" value="1" {{ old('is_active', $bot->is_active) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-[var(--border-subtle)] text-brand-500 focus:ring-2 focus:ring-brand-500/30">
                        Bot aktif (widget üzerinde gösterilsin)
                    </label>

                    <div class="flex justify-end pt-2">
                        <x-primary-button>Kaydet</x-primary-button>
                    </div>
                </form>
            </section>

            <section>
                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Canlı Önizleme</h3>
                <div class="relative h-80 rounded-2xl bg-[var(--card2)] p-4">
                    <div class="absolute bottom-4 right-4 w-72 overflow-hidden rounded-xl bg-[var(--card)] shadow-lg">
                        <div class="flex items-center gap-2 p-3" :style="{ backgroundColor: themeColor }">
                            <template x-if="mascotPreview">
                                <img :src="mascotPreview" class="h-8 w-8 rounded-full bg-[var(--card)] object-cover">
                            </template>
                            <span class="text-sm font-medium text-white">{{ $bot->name }}</span>
                        </div>
                        <div class="p-3 text-sm text-[var(--text)]" x-text="welcomeMessage || 'Karşılama mesajı burada görünecek.'"></div>
                    </div>
                </div>
            </section>
        </div>

        <section
            class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6"
            x-data="{
                copied: false,
                script: {{ Illuminate\Support\Js::from('<script src="'.rtrim(config('services.widget.url'), '/').'/embed.js" data-bot-key="'.$bot->public_key.'"></script>') }},
                copy() {
                    navigator.clipboard.writeText(this.script);
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2000);
                }
            }"
        >
            <h2 class="text-sm font-semibold text-[var(--text)]">Kurulum Kodu</h2>
            <p class="mt-1 text-sm text-[var(--muted)]">
                Aşağıdaki script etiketini müşterinin web sitesine, <code>&lt;/body&gt;</code>
                kapanış etiketinden hemen önce ekleyin.
            </p>

            <div class="mt-4">
                <x-input-label value="Bot Anahtarı (public_key)" />
                <div class="flex items-center gap-2">
                    <input type="text" readonly value="{{ $bot->public_key }}"
                        class="block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 font-mono text-sm text-[var(--text)]">
                </div>
            </div>

            <div class="mt-4">
                <x-input-label value="Script Etiketi" />
                <div class="relative">
                    <pre class="overflow-x-auto rounded-lg border border-[var(--border-subtle)] bg-slate-900 px-4 py-3 text-xs text-[var(--text)]"><code x-text="script"></code></pre>
                    <button type="button" @click="copy"
                        class="absolute right-2 top-2 inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1.5 text-xs font-medium text-white transition hover:bg-white/20">
                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                        <span x-text="copied ? 'Kopyalandı!' : 'Kopyala'"></span>
                    </button>
                </div>
            </div>

            @unless ($bot->domain)
                <p class="mt-3 text-xs text-amber-400">
                    ⚠️ Bu bot için henüz bir domain girilmedi (yukarıdaki "Yayınlanacağı Domain" alanı) —
                    domain girilmezse widget her origin'den çalışır, güvenlik için müşterinin gerçek
                    domain'ini eklemeniz önerilir.
                </p>
            @endunless
        </section>
    </div>
</x-app-layout>
