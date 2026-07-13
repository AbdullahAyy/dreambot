<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">{{ $bot->name }}</h2>
        <p class="text-xs text-[var(--muted)]">Teklif Mektubu</p>
    </x-slot>

    <div class="space-y-6"
        x-data="{
            template: '{{ old('offer_template', $bot->offer_template ?? 'classic') }}',
            heading: {{ Illuminate\Support\Js::from(old('offer_heading', $bot->offer_heading ?? '')) }},
            intro: {{ Illuminate\Support\Js::from(old('offer_intro', $bot->offer_intro ?? '')) }},
            closing: {{ Illuminate\Support\Js::from(old('offer_closing', $bot->offer_closing ?? '')) }},
            accentColor: '{{ old('offer_accent_color', $bot->offer_accent_color ?: ($bot->theme_color ?: '#10b981')) }}',
            ctaLabel: {{ Illuminate\Support\Js::from(old('offer_cta_label', $bot->offer_cta_label ?? '')) }},
            ctaUrl: {{ Illuminate\Support\Js::from(old('offer_cta_url', $bot->offer_cta_url ?? '')) }},
            showMascot: {{ old('offer_show_mascot', $bot->offer_show_mascot ?? true) ? 'true' : 'false' }},
            customHtml: {{ Illuminate\Support\Js::from(old('offer_custom_html', $bot->offer_custom_html ?? '')) }},
            aiDescription: '',
            generatingHtml: false,
            aiError: null,
            loadingPreview: false,
            async generateWithAi() {
                if (! this.aiDescription.trim()) {
                    return;
                }
                this.generatingHtml = true;
                this.aiError = null;
                try {
                    const res = await fetch('{{ route('bots.offer-template.generate', $bot) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ description: this.aiDescription }),
                    });
                    const data = await res.json();
                    if (! res.ok) {
                        this.aiError = data.message ?? 'Şablon oluşturulamadı.';
                        return;
                    }
                    this.customHtml = data.html;
                    await this.refreshPreview();
                } catch (e) {
                    this.aiError = 'Bir hata oluştu, lütfen tekrar deneyin.';
                } finally {
                    this.generatingHtml = false;
                }
            },
            async refreshPreview() {
                this.loadingPreview = true;
                try {
                    const res = await fetch('{{ route('bots.offer-template.preview', $bot) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'text/html',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({
                            offer_template: this.template,
                            offer_heading: this.heading,
                            offer_intro: this.intro,
                            offer_closing: this.closing,
                            offer_accent_color: this.accentColor,
                            offer_cta_label: this.ctaLabel,
                            offer_cta_url: this.ctaUrl,
                            offer_show_mascot: this.showMascot,
                            offer_custom_html: this.customHtml,
                        }),
                    });
                    const html = await res.text();
                    this.$refs.previewFrame.srcdoc = html;
                } finally {
                    this.loadingPreview = false;
                }
            },
            copyTag(tag) {
                navigator.clipboard?.writeText(tag);
            },
        }"
        x-init="refreshPreview()">

        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-400">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('bots.offer-template.update', $bot) }}">
            @csrf
            @method('PUT')

            <section class="rounded-2xl bg-[var(--card)] p-6 shadow-sm shadow-black/10">
                <h2 class="text-sm font-semibold text-[var(--text)]">Şablon Seç</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Ziyaretçilere gönderilen teklif e-postasının tasarımı. Değişiklikleri sağdaki önizlemede anında görebilirsiniz.</p>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        'classic' => ['label' => 'Klasik', 'desc' => 'Renkli üst bant, sade gövde'],
                        'modern' => ['label' => 'Modern', 'desc' => 'Büyük fiyat kartı, canlı vurgular'],
                        'corporate' => ['label' => 'Kurumsal', 'desc' => 'Resmi mektup görünümü'],
                        ...($bot->client->hasFeature('offer_custom_html') ? ['custom' => ['label' => 'Kendi HTML\'im', 'desc' => 'Sıfırdan kendi tasarımınız']] : []),
                    ] as $value => $meta)
                        <label class="cursor-pointer rounded-xl border p-3 transition"
                            :class="template === '{{ $value }}' ? 'border-brand-500 bg-brand-500/5' : 'border-[var(--border-subtle)] hover:border-brand-500/40'">
                            <input type="radio" name="offer_template" value="{{ $value }}" x-model="template" class="sr-only" @change="refreshPreview()">

                            <span class="flex items-center gap-2 text-sm font-semibold text-[var(--text)]">
                                <i data-lucide="{{ $value === 'custom' ? 'code-2' : 'mail' }}" class="h-4 w-4" :class="template === '{{ $value }}' ? 'text-brand-500' : 'text-[var(--muted)]'"></i>
                                {{ $meta['label'] }}
                            </span>
                            <span class="mt-1 block text-xs text-[var(--muted)]">{{ $meta['desc'] }}</span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('offer_template')" class="mt-2" />
            </section>

            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl bg-[var(--card)] p-6 shadow-sm shadow-black/10">
                    <div x-show="template !== 'custom'" class="space-y-4">
                        <h2 class="text-sm font-semibold text-[var(--text)]">Şablon İçeriği</h2>

                        <div>
                            <x-input-label for="offer_heading" value="Başlık" />
                            <input type="text" id="offer_heading" name="offer_heading" x-model="heading" @input.debounce.600ms="refreshPreview()"
                                maxlength="255" placeholder="Şablonun varsayılan başlığı kullanılır"
                                class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            <x-input-error :messages="$errors->get('offer_heading')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="offer_intro" value="Giriş Metni" />
                            <textarea id="offer_intro" name="offer_intro" x-model="intro" @input.debounce.600ms="refreshPreview()" rows="3" maxlength="1000"
                                placeholder="Şablonun varsayılan giriş metni kullanılır"
                                class="mt-1 w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                            <x-input-error :messages="$errors->get('offer_intro')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="offer_closing" value="Kapanış Metni" />
                            <textarea id="offer_closing" name="offer_closing" x-model="closing" @input.debounce.600ms="refreshPreview()" rows="2" maxlength="1000"
                                placeholder="Şablonun varsayılan kapanış metni kullanılır"
                                class="mt-1 w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                            <x-input-error :messages="$errors->get('offer_closing')" class="mt-1.5" />
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="offer_accent_color" value="Vurgu Rengi" />
                                <div class="mt-1 flex items-center gap-2">
                                    <input type="color" x-model="accentColor" @input="refreshPreview()" class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-[var(--border-subtle)] bg-[var(--page)]">
                                    <input type="text" name="offer_accent_color" x-model="accentColor" @input.debounce.600ms="refreshPreview()" maxlength="7"
                                        class="w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                </div>
                                <x-input-error :messages="$errors->get('offer_accent_color')" class="mt-1.5" />
                            </div>

                            <div>
                                <x-input-label for="offer_cta_label" value="Buton Metni" />
                                <input type="text" id="offer_cta_label" name="offer_cta_label" x-model="ctaLabel" @input.debounce.600ms="refreshPreview()"
                                    maxlength="60" placeholder="Teklifi İncele"
                                    class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <x-input-error :messages="$errors->get('offer_cta_label')" class="mt-1.5" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="offer_cta_url" value="Buton Linki" />
                            <input type="url" id="offer_cta_url" name="offer_cta_url" x-model="ctaUrl" @input.debounce.600ms="refreshPreview()"
                                maxlength="255" placeholder="https://sirketiniz.com (boşsa web siteniz kullanılır)"
                                class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            <x-input-error :messages="$errors->get('offer_cta_url')" class="mt-1.5" />
                        </div>

                        <label class="flex items-center gap-2.5 text-sm text-[var(--text)]">
                            <input type="hidden" name="offer_show_mascot" value="0">
                            <input type="checkbox" name="offer_show_mascot" value="1" x-model="showMascot" @change="refreshPreview()"
                                class="h-4 w-4 rounded border-[var(--border-subtle)] text-brand-500 focus:ring-2 focus:ring-brand-500/30">
                            Maskot/logoyu mektupta göster
                        </label>
                    </div>

                    <div x-show="template === 'custom'" x-cloak class="space-y-4">
                        <h2 class="text-sm font-semibold text-[var(--text)]">Özel HTML</h2>
                        <p class="text-xs text-[var(--muted)]">
                            Kendi tasarımınızı yazın, aşağıdaki etiketleri kullandığınız yere gerçek veriler otomatik yerleştirilir.
                        </p>

                        <div class="rounded-xl border border-brand-500/20 bg-brand-500/5 p-4">
                            <p class="flex items-center gap-1.5 text-xs font-semibold text-[var(--text)]">
                                <i data-lucide="sparkles" class="h-3.5 w-3.5 text-brand-500"></i> AI ile Oluştur
                            </p>
                            <p class="mt-1 text-xs text-[var(--muted)]">Kafanızdaki tasarımı anlatın, AI sizin için hazır bir HTML şablonu oluştursun.</p>
                            <textarea x-model="aiDescription" rows="2" maxlength="1000"
                                placeholder="Örn: Üstte lacivert bir başlık şeridi olsun, ortada teklif metni, altında yeşil bir buton olsun"
                                class="mt-2 w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                            <p x-show="aiError" x-cloak class="mt-2 text-xs text-rose-500" x-text="aiError"></p>
                            <button type="button" @click="generateWithAi()" :disabled="generatingHtml || !aiDescription.trim()"
                                class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60">
                                <i data-lucide="wand-2" class="h-3.5 w-3.5"></i>
                                <span x-show="!generatingHtml">Şablon Oluştur</span>
                                <span x-show="generatingHtml" x-cloak>Oluşturuluyor...</span>
                            </button>
                        </div>

                        <textarea name="offer_custom_html" x-model="customHtml" @input.debounce.600ms="refreshPreview()" rows="14"
                            placeholder="&lt;table&gt;...&lt;/table&gt;"
                            class="w-full resize-y rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 font-mono text-xs leading-relaxed placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                        <x-input-error :messages="$errors->get('offer_custom_html')" class="mt-1.5" />

                        <div class="rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] p-4">
                            <p class="text-xs font-semibold text-[var(--text)]">Kullanılabilir Etiketler</p>
                            <ul class="mt-2 space-y-1.5 text-xs text-[var(--muted)]">
                                @foreach ([
                                    '{{ teklif_konusu }}' => 'Teklifin konusu/başlığı',
                                    '{{ teklif_icerik }}' => "AI'ın oluşturduğu teklif metni (HTML)",
                                    '{{ fiyat_araligi }}' => 'Tahmini fiyat aralığı',
                                    '{{ onerilen_paket }}' => 'Önerilen paket adı',
                                    '{{ sirket_adi }}' => 'Şirketinizin adı',
                                    '{{ bot_adi }}' => 'Bot adı',
                                    '{{ imza }}' => 'E-posta imzanız',
                                    '{{ alici_email }}' => 'Ziyaretçinin e-posta adresi',
                                    '{{ tarih }}' => 'Gönderim tarihi',
                                    '{{ cta_metni }}' => 'Buton metni',
                                    '{{ cta_link }}' => 'Buton linki',
                                    '{{ vurgu_rengi }}' => 'Vurgu renginiz (hex)',
                                ] as $tag => $desc)
                                    <li class="flex items-center justify-between gap-2">
                                        <span><code class="rounded bg-[var(--card2)] px-1.5 py-0.5 text-[var(--text)]">{{ $tag }}</code> — {{ $desc }}</span>
                                        <button type="button" @click="copyTag('{{ $tag }}')" class="shrink-0 text-[var(--muted)] hover:text-brand-500">
                                            <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </section>

                <section class="flex h-[calc(100vh-7rem)] flex-col rounded-2xl bg-[var(--card)] p-6 shadow-sm shadow-black/10 lg:sticky lg:top-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-[var(--text)]">Önizleme</h2>
                        <button type="button" @click="refreshPreview()" :disabled="loadingPreview"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-[var(--border-subtle)] px-3 py-1.5 text-xs font-medium text-[var(--muted)] transition hover:text-[var(--text)] disabled:opacity-60">
                            <i data-lucide="refresh-cw" class="h-3.5 w-3.5"></i>
                            <span x-show="!loadingPreview">Yenile</span>
                            <span x-show="loadingPreview" x-cloak>Yükleniyor...</span>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-[var(--muted)]">Örnek verilerle gösterilir, gerçek teklif e-postasıyla birebir aynı tasarımı kullanır.</p>
                    <iframe x-ref="previewFrame" class="mt-4 w-full flex-1 rounded-xl border border-[var(--border-subtle)] bg-white" sandbox=""></iframe>
                </section>
            </div>

            <section class="mt-6 rounded-2xl bg-[var(--card)] p-6 shadow-sm shadow-black/10"
                x-data="{ notifyOnSend: {{ old('offer_notify_on_send', $bot->offer_notify_on_send) ? 'true' : 'false' }}, smtpEnabled: {{ old('smtp_enabled', $bot->smtp_enabled) ? 'true' : 'false' }} }">
                <h2 class="text-sm font-semibold text-[var(--text)]">Ayarlar</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Gönderim, bildirim ve AI ile ilgili ek ayarlar.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @if ($bot->client->hasFeature('offer_cc_notifications'))
                        <div>
                            <x-input-label for="offer_cc_email" value="CC E-postası" />
                            <input type="email" id="offer_cc_email" name="offer_cc_email" value="{{ old('offer_cc_email', $bot->offer_cc_email) }}"
                                placeholder="ör. satis@sirketiniz.com"
                                class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            <p class="mt-1 text-xs text-[var(--muted)]">Gönderilen her teklifin CC'sine eklenir.</p>
                            <x-input-error :messages="$errors->get('offer_cc_email')" class="mt-1.5" />
                        </div>
                    @endif

                    <div>
                        <x-input-label for="ai_tone" value="AI Tonu" />
                        <select id="ai_tone" name="ai_tone" class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            @foreach (['resmi' => 'Resmi', 'samimi' => 'Samimi', 'esprili' => 'Esprili', 'profesyonel' => 'Profesyonel'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('ai_tone', $bot->client->ai_tone) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-[var(--muted)]">Bu ayar İşletme Profili ekranıyla ortaktır.</p>
                        <x-input-error :messages="$errors->get('ai_tone')" class="mt-1.5" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="ai_extra_info" value="AI'a Ekstra Bilgi" />
                        <textarea id="ai_extra_info" name="ai_extra_info" rows="2" maxlength="2000"
                            placeholder="AI'ın teklif yazarken dikkate almasını istediğiniz ek bilgiler"
                            class="mt-1 w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old('ai_extra_info', $bot->client->ai_extra_info) }}</textarea>
                        <x-input-error :messages="$errors->get('ai_extra_info')" class="mt-1.5" />
                    </div>

                    @if ($bot->client->hasFeature('offer_cc_notifications'))
                        <div class="sm:col-span-2">
                            <label class="flex items-center gap-2.5 text-sm text-[var(--text)]">
                                <input type="hidden" name="offer_notify_on_send" value="0">
                                <input type="checkbox" name="offer_notify_on_send" value="1" x-model="notifyOnSend"
                                    class="h-4 w-4 rounded border-[var(--border-subtle)] text-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                Teklif gönderildiğinde bana bildirim maili gönder
                            </label>
                            <div x-show="notifyOnSend" x-cloak class="mt-2">
                                <input type="email" name="offer_notify_email" value="{{ old('offer_notify_email', $bot->offer_notify_email) }}"
                                    placeholder="bildirim@sirketiniz.com"
                                    class="block w-full max-w-sm rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <x-input-error :messages="$errors->get('offer_notify_email')" class="mt-1.5" />
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-6 border-t border-[var(--border-subtle)] pt-5">
                    @if ($bot->client->hasFeature('custom_smtp'))
                        <label class="flex items-center gap-2.5 text-sm font-medium text-[var(--text)]">
                            <input type="hidden" name="smtp_enabled" value="0">
                            <input type="checkbox" name="smtp_enabled" value="1" x-model="smtpEnabled"
                                class="h-4 w-4 rounded border-[var(--border-subtle)] text-brand-500 focus:ring-2 focus:ring-brand-500/30">
                            Teklifleri kendi e-posta adresimden gönder (özel SMTP)
                        </label>
                        <p class="mt-1 text-xs text-[var(--muted)]">Kapalıyken teklifler platformun genel gönderim adresinden gider.</p>

                        <div x-show="smtpEnabled" x-cloak class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="smtp_host" value="SMTP Sunucu" />
                                <input type="text" id="smtp_host" name="smtp_host" value="{{ old('smtp_host', $bot->smtp_host) }}" placeholder="smtp.sirketiniz.com"
                                    class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <x-input-error :messages="$errors->get('smtp_host')" class="mt-1.5" />
                            </div>
                            <div>
                                <x-input-label for="smtp_port" value="Port" />
                                <input type="number" id="smtp_port" name="smtp_port" value="{{ old('smtp_port', $bot->smtp_port ?? 587) }}"
                                    class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <x-input-error :messages="$errors->get('smtp_port')" class="mt-1.5" />
                            </div>
                            <div>
                                <x-input-label for="smtp_username" value="Kullanıcı Adı" />
                                <input type="text" id="smtp_username" name="smtp_username" value="{{ old('smtp_username', $bot->smtp_username) }}"
                                    class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <x-input-error :messages="$errors->get('smtp_username')" class="mt-1.5" />
                            </div>
                            <div>
                                <x-input-label for="smtp_password" value="Şifre" />
                                <input type="password" id="smtp_password" name="smtp_password" autocomplete="new-password"
                                    placeholder="{{ $bot->smtp_password ? '••••••••  (değiştirmek için doldurun)' : '' }}"
                                    class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <x-input-error :messages="$errors->get('smtp_password')" class="mt-1.5" />
                            </div>
                            <div>
                                <x-input-label for="smtp_encryption" value="Şifreleme" />
                                <select id="smtp_encryption" name="smtp_encryption" class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                    @foreach (['tls' => 'TLS', 'ssl' => 'SSL'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('smtp_encryption', $bot->smtp_encryption ?? 'tls') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('smtp_encryption')" class="mt-1.5" />
                            </div>
                            <div>
                                <x-input-label for="smtp_from_address" value="Gönderen Adresi" />
                                <input type="email" id="smtp_from_address" name="smtp_from_address" value="{{ old('smtp_from_address', $bot->smtp_from_address) }}"
                                    class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <x-input-error :messages="$errors->get('smtp_from_address')" class="mt-1.5" />
                            </div>
                            <div>
                                <x-input-label for="smtp_from_name" value="Gönderen Adı" />
                                <input type="text" id="smtp_from_name" name="smtp_from_name" value="{{ old('smtp_from_name', $bot->smtp_from_name) }}"
                                    class="mt-1 block w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <x-input-error :messages="$errors->get('smtp_from_name')" class="mt-1.5" />
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-[var(--border-subtle)] p-4 text-sm text-[var(--muted)]">
                            <i data-lucide="lock" class="mr-1.5 inline h-3.5 w-3.5"></i>
                            Özel SMTP ile gönderim mevcut planınızda yer almıyor.
                        </div>
                    @endif
                </div>
            </section>

            <div class="mt-6 flex items-center justify-between rounded-2xl bg-[var(--card)] px-6 py-4 shadow-sm shadow-black/10">
                <p class="text-xs text-[var(--muted)]">Değişiklikleriniz kaydedilene kadar uygulanmaz.</p>
                <x-primary-button>
                    <i data-lucide="save" class="h-4 w-4"></i> Kaydet
                </x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
