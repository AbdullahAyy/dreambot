<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Entegrasyonlar</h2>
        <p class="text-xs text-[var(--muted)]">Google ile giriş, e-posta (SMTP) ve Claude API ayarları</p>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('superadmin.integrations.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">Google ile Giriş</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">
                    Kullanıcı panelindeki "Google ile Giriş Yap" butonu için. Redirect URI olarak
                    <code class="rounded bg-[var(--card2)] px-1.5 py-0.5 text-[var(--text)]">{{ url('/auth/google/callback') }}</code>
                    Google Cloud Console'da kayıtlı olmalı.
                </p>

                <div class="mt-4 space-y-4">
                    <div>
                        <x-input-label for="google_client_id" value="Client ID" />
                        <x-text-input id="google_client_id" name="google_client_id" class="block w-full" :value="old('google_client_id', $settings->google_client_id)" />
                        <x-input-error :messages="$errors->get('google_client_id')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="google_client_secret" value="Client Secret" />
                        <x-text-input id="google_client_secret" name="google_client_secret" type="password" class="block w-full" :value="old('google_client_secret')"
                            placeholder="{{ filled($settings->google_client_secret) ? '•••••••• (kayıtlı — değiştirmek için yeni bir değer girin)' : 'Henüz girilmedi' }}" />
                        <x-input-error :messages="$errors->get('google_client_secret')" class="mt-1.5" />
                    </div>
                </div>
            </section>

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">E-posta (SMTP)</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Teklif ve bildirim e-postalarının gönderildiği SMTP sunucusu.</p>
                @if (\App\Providers\DynamicSettingsServiceProvider::usesApiMailer())
                    <p class="mt-2 rounded-lg bg-[var(--card2)] px-3 py-2 text-xs text-[var(--text)]" data-testid="api-mailer-notice">
                        Sunucu yapılandırmasında e-posta servisi <strong>{{ config('mail.default') }}</strong> seçili; aşağıdaki SMTP sunucusu kullanılmıyor.
                        Gönderen adresi ve adı yine buradan alınır.
                    </p>
                @endif

                <div class="mt-4 space-y-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <x-input-label for="mail_host" value="Host" />
                            <x-text-input id="mail_host" name="mail_host" class="block w-full" :value="old('mail_host', $settings->mail_host)" placeholder="smtp.gmail.com" />
                            <x-input-error :messages="$errors->get('mail_host')" class="mt-1.5" />
                        </div>
                        <div>
                            <x-input-label for="mail_port" value="Port" />
                            <x-text-input id="mail_port" name="mail_port" type="number" class="block w-full" :value="old('mail_port', $settings->mail_port)" placeholder="587" />
                            <x-input-error :messages="$errors->get('mail_port')" class="mt-1.5" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="mail_scheme" value="Şifreleme" />
                        <select id="mail_scheme" name="mail_scheme"
                            class="w-full rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2.5 text-sm focus:border-brand-400 focus:bg-[var(--card)] focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            @php($currentScheme = old('mail_scheme', $settings->mail_scheme))
                            <option value="" @selected(! $currentScheme)>Otomatik (STARTTLS, port 587 için önerilir)</option>
                            <option value="tls" @selected($currentScheme === 'tls')>TLS</option>
                            <option value="ssl" @selected($currentScheme === 'ssl')>SSL (port 465)</option>
                        </select>
                        <x-input-error :messages="$errors->get('mail_scheme')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="mail_username" value="Kullanıcı Adı" />
                        <x-text-input id="mail_username" name="mail_username" class="block w-full" :value="old('mail_username', $settings->mail_username)" placeholder="ornek@gmail.com" />
                        <x-input-error :messages="$errors->get('mail_username')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="mail_password" value="Şifre / Uygulama Şifresi" />
                        <x-text-input id="mail_password" name="mail_password" type="password" class="block w-full" :value="old('mail_password')"
                            placeholder="{{ filled($settings->mail_password) ? '•••••••• (kayıtlı — değiştirmek için yeni bir değer girin)' : 'Henüz girilmedi' }}" />
                        <x-input-error :messages="$errors->get('mail_password')" class="mt-1.5" />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <x-input-label for="mail_from_address" value="Gönderen E-posta" />
                            <x-text-input id="mail_from_address" name="mail_from_address" type="email" class="block w-full" :value="old('mail_from_address', $settings->mail_from_address)" />
                            <x-input-error :messages="$errors->get('mail_from_address')" class="mt-1.5" />
                        </div>
                        <div>
                            <x-input-label for="mail_from_name" value="Gönderen Adı" />
                            <x-text-input id="mail_from_name" name="mail_from_name" class="block w-full" :value="old('mail_from_name', $settings->mail_from_name)" />
                            <x-input-error :messages="$errors->get('mail_from_name')" class="mt-1.5" />
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">Claude API</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Otomatik teklif üretiminde kullanılan Anthropic API anahtarı.</p>

                <div class="mt-4">
                    <x-input-label for="anthropic_api_key" value="API Anahtarı" />
                    <x-text-input id="anthropic_api_key" name="anthropic_api_key" type="password" class="block w-full" :value="old('anthropic_api_key')"
                        placeholder="{{ filled($settings->anthropic_api_key) ? '•••••••• (kayıtlı — değiştirmek için yeni bir değer girin)' : 'Henüz girilmedi' }}" />
                    <x-input-error :messages="$errors->get('anthropic_api_key')" class="mt-1.5" />
                </div>
            </section>

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-sm font-semibold text-[var(--text)]">İyzico (Abonelik Ödemeleri)</h2>
                <p class="mt-1 text-xs text-[var(--muted)]">Ajans abonelik ödemelerinin tahsil edildiği ödeme sağlayıcısı.</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <x-input-label for="iyzico_api_key" value="API Anahtarı" />
                        <x-text-input id="iyzico_api_key" name="iyzico_api_key" type="password" class="block w-full" :value="old('iyzico_api_key')"
                            placeholder="{{ filled($settings->iyzico_api_key) ? '•••••••• (kayıtlı — değiştirmek için yeni bir değer girin)' : 'Henüz girilmedi' }}" />
                        <x-input-error :messages="$errors->get('iyzico_api_key')" class="mt-1.5" />
                    </div>

                    <div>
                        <x-input-label for="iyzico_secret_key" value="Secret Key" />
                        <x-text-input id="iyzico_secret_key" name="iyzico_secret_key" type="password" class="block w-full" :value="old('iyzico_secret_key')"
                            placeholder="{{ filled($settings->iyzico_secret_key) ? '•••••••• (kayıtlı — değiştirmek için yeni bir değer girin)' : 'Henüz girilmedi' }}" />
                        <x-input-error :messages="$errors->get('iyzico_secret_key')" class="mt-1.5" />
                    </div>

                    <label class="flex items-center gap-2 text-sm text-[var(--text)]">
                        <input type="checkbox" name="iyzico_sandbox" value="1" class="rounded border-[var(--border-subtle)]" @checked(old('iyzico_sandbox', $settings->iyzico_sandbox))>
                        Sandbox (test) modu
                    </label>
                    <p class="text-xs text-[var(--muted)]">Sandbox modu kapatılırsa gerçek kartlardan gerçek tahsilat yapılır — production anahtarlarını girmeden kapatmayın.</p>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                    <i data-lucide="save" class="h-4 w-4"></i> Kaydet
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
