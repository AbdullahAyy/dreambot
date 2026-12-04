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
                widgetTheme: '{{ old('widget_theme', $bot->widget_theme ?? 'dark') }}',
                widgetBgColor: '{{ old('widget_bg_color', $bot->widget_bg_color ?: '#14151f') }}',
                hasCustomBg: {{ old('widget_bg_color', $bot->widget_bg_color) ? 'true' : 'false' }},
                widgetFont: '{{ old('widget_font', $bot->widget_font ?? 'system') }}',
                welcomeMessage: {{ Illuminate\Support\Js::from(old('welcome_message', $bot->welcome_message ?? '')) }},
                mascotPreview: '{{ $bot->mascot_image_url ?? '' }}',
                mascotChoice: '{{ $bot->mascot_image && str_starts_with($bot->mascot_image, 'preset:') ? substr($bot->mascot_image, 7) : '' }}',
                removeMascot: false,
                position: '{{ old('position', $bot->position ?? 'bottom-right') }}',
                autoOpenSeconds: {{ (int) old('auto_open_seconds', $bot->auto_open_seconds ?? 0) }},
                onMascotChange(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.mascotPreview = URL.createObjectURL(file);
                        this.mascotChoice = '';
                        this.removeMascot = false;
                    }
                },
                selectMascotPreset(filename, url) {
                    this.mascotPreview = url;
                    this.mascotChoice = filename;
                    this.removeMascot = false;
                    this.$refs.mascotFileInput.value = '';
                },
                clearMascot() {
                    this.mascotPreview = '';
                    this.mascotChoice = '';
                    this.removeMascot = true;
                    this.$refs.mascotFileInput.value = '';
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
                        <x-input-label for="theme_color" value="Tema Rengi (Vurgu)" />
                        <input id="theme_color" name="theme_color" type="color" x-model="themeColor" class="block h-10 w-20 rounded-lg border border-[var(--border-subtle)] p-1">
                        <p class="mt-1.5 text-xs text-[var(--muted)]">Bubble, başlık ve butonlarda kullanılır.</p>
                        <x-input-error :messages="$errors->get('theme_color')" class="mt-1.5" />
                    </div>

                    @if ($bot->client->hasFeature('widget_theme_customize'))
                        <div>
                            <x-input-label value="Panel Teması" />
                            <div class="mt-1.5 flex gap-3">
                                <button type="button" @click="widgetTheme = 'dark'"
                                    :class="widgetTheme === 'dark' ? 'border-brand-500 bg-brand-500/10 text-[var(--text)]' : 'border-[var(--border-subtle)] text-[var(--muted)]'"
                                    class="flex-1 rounded-xl border px-4 py-2.5 text-sm font-medium transition hover:border-brand-400/60">
                                    Koyu
                                </button>
                                <button type="button" @click="widgetTheme = 'light'"
                                    :class="widgetTheme === 'light' ? 'border-brand-500 bg-brand-500/10 text-[var(--text)]' : 'border-[var(--border-subtle)] text-[var(--muted)]'"
                                    class="flex-1 rounded-xl border px-4 py-2.5 text-sm font-medium transition hover:border-brand-400/60">
                                    Açık
                                </button>
                            </div>
                            <input type="hidden" name="widget_theme" x-model="widgetTheme">
                            <x-input-error :messages="$errors->get('widget_theme')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label value="Panel Arka Plan Rengi" />
                            <div class="mt-1.5 flex items-center gap-2">
                                <input type="color" x-model="widgetBgColor" @input="hasCustomBg = true" class="h-10 w-20 rounded-lg border border-[var(--border-subtle)] p-1">
                                <button type="button" x-show="hasCustomBg" x-cloak @click="hasCustomBg = false" class="text-xs font-medium text-[var(--muted)] hover:text-rose-400">Varsayılana dön</button>
                            </div>
                            <input type="hidden" name="widget_bg_color" :value="hasCustomBg ? widgetBgColor : ''">
                            <p class="mt-1.5 text-xs text-[var(--muted)]">Boş bırakılırsa seçili panel temasının varsayılan arka planı kullanılır.</p>
                            <x-input-error :messages="$errors->get('widget_bg_color')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="widget_font" value="Yazı Tipi" />
                            <select id="widget_font" name="widget_font" x-model="widgetFont"
                                class="w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <option value="system">Sistem Fontu</option>
                                <option value="inter">Inter</option>
                                <option value="poppins">Poppins</option>
                                <option value="roboto">Roboto</option>
                                <option value="nunito">Nunito</option>
                                <option value="montserrat">Montserrat</option>
                                <option value="plus-jakarta">Plus Jakarta Sans</option>
                            </select>
                            <x-input-error :messages="$errors->get('widget_font')" class="mt-1.5" />
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-[var(--border-subtle)] p-4 text-sm text-[var(--muted)]">
                            <i data-lucide="lock" class="mr-1.5 inline h-3.5 w-3.5"></i>
                            Widget tema/renk/font özelleştirme mevcut planınızda yer almıyor.
                        </div>
                    @endif

                    <div>
                        <x-input-label for="welcome_message" value="Karşılama Mesajı" />
                        <textarea id="welcome_message" name="welcome_message" rows="3" x-model="welcomeMessage"
                            class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                        <x-input-error :messages="$errors->get('welcome_message')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label value="Maskot Görseli" />

                        <div class="mt-1.5 flex items-center gap-4">
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-full bg-[var(--card2)]">
                                <template x-if="mascotPreview">
                                    <img :src="mascotPreview" class="h-full w-full object-cover">
                                </template>
                                <template x-if="!mascotPreview">
                                    {{-- Alpine'ın x-if ile klonladığı düğümler lucide.createIcons() çalıştıktan
                                         sonra DOM'a eklendiği için data-lucide burada işlenmez; bu yüzden
                                         hazır maskotlarla aynı çizgi ikonu doğrudan inline SVG olarak kullanılıyor. --}}
                                    <div class="flex h-full w-full items-center justify-center text-[var(--muted)]">
                                        <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="4" y="8" width="16" height="12" rx="4"/>
                                            <line x1="12" y1="8" x2="12" y2="4"/>
                                            <circle cx="12" cy="3" r="1" fill="currentColor" stroke="none"/>
                                            <circle cx="9" cy="14" r="1" fill="currentColor" stroke="none"/>
                                            <circle cx="15" cy="14" r="1" fill="currentColor" stroke="none"/>
                                            <path d="M9 18h6"/>
                                        </svg>
                                    </div>
                                </template>
                            </div>

                            <div class="flex flex-col gap-2">
                                @if ($bot->client->hasFeature('custom_mascot_upload'))
                                    <label class="inline-flex w-fit cursor-pointer items-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--overlay-strong)]">
                                        <i data-lucide="upload" class="h-4 w-4"></i> Fotoğraf Yükle
                                        <input x-ref="mascotFileInput" id="mascot_image" name="mascot_image" type="file" accept="image/*" @change="onMascotChange" class="hidden">
                                    </label>
                                @endif

                                <button type="button" x-show="mascotPreview" x-cloak @click="clearMascot"
                                    class="inline-flex w-fit items-center gap-2 rounded-xl border border-[var(--border-subtle)] px-4 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:border-rose-500/40 hover:text-rose-400">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i> Kaldır
                                </button>
                            </div>
                        </div>

                        <input type="hidden" name="mascot_choice" x-model="mascotChoice">
                        <input type="hidden" name="remove_mascot" :value="removeMascot ? '1' : '0'">

                        <x-input-error :messages="$errors->get('mascot_image')" class="mt-1.5" />
                        <x-input-error :messages="$errors->get('mascot_choice')" class="mt-1.5" />

                        <div class="mt-3">
                            <p class="mb-2 text-xs font-medium text-[var(--muted)]">Ya da hazır maskotlardan birini seçin</p>
                            <div class="flex flex-wrap gap-3">
                                @foreach (\App\Models\Bot::MASCOT_PRESETS as $preset)
                                    <button
                                        type="button"
                                        @click="selectMascotPreset('{{ $preset }}', '{{ asset('images/mascots/'.$preset) }}')"
                                        title="Bu maskotu seç"
                                        class="h-14 w-14 shrink-0 overflow-hidden rounded-full transition hover:ring-2 hover:ring-brand-400/70 hover:ring-offset-2 hover:ring-offset-[var(--card)]"
                                        :class="mascotChoice === '{{ $preset }}' ? 'ring-2 ring-brand-500 ring-offset-2 ring-offset-[var(--card)]' : ''"
                                    >
                                        <img src="{{ asset('images/mascots/'.$preset) }}" alt="Hazır maskot" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div>
                        <x-input-label value="Widget Konumu" />
                        <div class="mt-1.5 flex gap-3">
                            <button type="button" @click="position = 'bottom-right'"
                                :class="position === 'bottom-right' ? 'border-brand-500 bg-brand-500/10 text-[var(--text)]' : 'border-[var(--border-subtle)] text-[var(--muted)]'"
                                class="flex-1 rounded-xl border px-4 py-2.5 text-sm font-medium transition hover:border-brand-400/60">
                                Sağ Alt
                            </button>
                            <button type="button" @click="position = 'bottom-left'"
                                :class="position === 'bottom-left' ? 'border-brand-500 bg-brand-500/10 text-[var(--text)]' : 'border-[var(--border-subtle)] text-[var(--muted)]'"
                                class="flex-1 rounded-xl border px-4 py-2.5 text-sm font-medium transition hover:border-brand-400/60">
                                Sol Alt
                            </button>
                        </div>
                        <input type="hidden" name="position" x-model="position">
                        <x-input-error :messages="$errors->get('position')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="auto_open_seconds" value="Otomatik Açılma" />
                        <div class="mt-1.5 flex items-center gap-2">
                            <x-text-input id="auto_open_seconds" name="auto_open_seconds" type="number" min="0" max="120" class="block w-24" x-model="autoOpenSeconds" />
                            <span class="text-sm text-[var(--muted)]">saniye sonra</span>
                        </div>
                        <p class="mt-1.5 text-xs text-[var(--muted)]">Ziyaretçi sayfaya geldikten belirtilen süre sonra widget kendiliğinden açılır. 0 = otomatik açılmaz, ziyaretçi tıklayarak açar.</p>
                        <x-input-error :messages="$errors->get('auto_open_seconds')" class="mt-1.5" />
                    </div>

                    <div class="border-t border-[var(--border-subtle)] pt-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Teklif E-postası</h3>

                        <div class="mt-3">
                            <x-input-label for="email_signature" value="İmza / Kapanış Metni" />
                            <textarea id="email_signature" name="email_signature" rows="3"
                                placeholder="Örn: Sorularınız için bize ulaşabilirsiniz.&#10;Saygılarımızla, Dijital Ajans Ekibi"
                                class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old('email_signature', $bot->email_signature) }}</textarea>
                            <p class="mt-1.5 text-xs text-[var(--muted)]">Claude'un oluşturduğu teklif metninden sonra, e-postanın altına eklenir.</p>
                            <x-input-error :messages="$errors->get('email_signature')" class="mt-1.5" />
                        </div>

                        <div class="mt-4">
                            <x-input-label for="email_reply_to" value="Yanıt Adresi (Reply-To)" />
                            <x-text-input id="email_reply_to" name="email_reply_to" type="email" class="block w-full sm:w-80" :value="old('email_reply_to', $bot->email_reply_to)" placeholder="teklifler@ajansiniz.com" />
                            <p class="mt-1.5 text-xs text-[var(--muted)]">Ziyaretçi teklif e-postasını yanıtlarsa, yanıt bu adrese gitsin.</p>
                            <x-input-error :messages="$errors->get('email_reply_to')" class="mt-1.5" />
                        </div>
                    </div>

                    <div>
                        <label class="flex items-center gap-2.5 text-sm text-[var(--text)]">
                            <input id="is_active" name="is_active" type="checkbox" value="1" {{ old('is_active', $bot->is_active) ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-[var(--border-subtle)] text-brand-500 focus:ring-2 focus:ring-brand-500/30">
                            Bot aktif (widget üzerinde gösterilsin)
                        </label>
                        <x-input-error :messages="$errors->get('is_active')" class="mt-1.5" />
                    </div>

                    <div class="flex justify-end pt-2">
                        <x-primary-button>Kaydet</x-primary-button>
                    </div>
                </form>
            </section>

            <section>
                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Canlı Önizleme</h3>
                <div class="relative h-80 rounded-2xl bg-[var(--card2)] p-4"
                    x-data="{
                        fontStacks: {
                            system: 'system-ui, sans-serif', inter: '\'Inter\', sans-serif', poppins: '\'Poppins\', sans-serif',
                            roboto: '\'Roboto\', sans-serif', nunito: '\'Nunito\', sans-serif', montserrat: '\'Montserrat\', sans-serif',
                            'plus-jakarta': '\'Plus Jakarta Sans\', sans-serif',
                        },
                        get previewBg() { return hasCustomBg ? widgetBgColor : (widgetTheme === 'light' ? '#ffffff' : '#14151f') },
                        get previewText() { return widgetTheme === 'light' ? '#0f172a' : '#f1f5f9' },
                        get previewMuted() { return widgetTheme === 'light' ? '#64748b' : '#94a3b8' },
                    }">
                    <div class="absolute bottom-4 w-72 overflow-hidden rounded-xl shadow-lg"
                        :class="position === 'bottom-left' ? 'left-4' : 'right-4'"
                        :style="{ backgroundColor: previewBg, fontFamily: fontStacks[widgetFont] }">
                        <div class="flex items-center gap-2 p-3" :style="{ backgroundColor: themeColor }">
                            <template x-if="mascotPreview">
                                <img :src="mascotPreview" class="h-8 w-8 rounded-full bg-[var(--card)] object-cover">
                            </template>
                            <span class="text-sm font-medium text-white">{{ $bot->name }}</span>
                        </div>
                        <div class="p-3 text-sm" :style="{ color: previewText }" x-text="welcomeMessage || 'Karşılama mesajı burada görünecek.'"></div>
                        <p class="border-t px-3 py-1.5 text-center text-[9px]" :style="{ color: previewMuted, borderColor: hasCustomBg ? 'transparent' : (widgetTheme === 'light' ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.08)') }">Powered by {{ config('product.name') }}</p>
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
                    <pre class="overflow-x-auto rounded-lg border border-[var(--border-subtle)] bg-slate-900 px-4 py-3 text-xs text-slate-100"><code x-text="script"></code></pre>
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
