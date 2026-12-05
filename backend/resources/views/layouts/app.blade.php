<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $siteSettings = \App\Models\SiteSetting::current();
        @endphp

        <title>{{ $siteSettings->displayTitle() }}</title>
        @if ($siteSettings->favicon_url)
            <link rel="icon" href="{{ $siteSettings->favicon_url }}">
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=nunito:300,400,500,600,700|syne:600,700,800&display=swap" rel="stylesheet" />

        <script>
            // Sayfa render edilmeden önce tema tercihini uygula (FOUC önlemi)
            (function () {
                const theme = localStorage.getItem('theme');
                if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            })();

            // Sidebar daraltma tercihini de aynı şekilde render'dan önce
            // uygula — aksi halde sayfa açılışta önce geniş sidebar görünüp
            // sonra dar hale zıplar (bkz. yukarıdaki tema FOUC önlemiyle
            // aynı desen).
            (function () {
                if (localStorage.getItem('sidebar-collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed-init');
                }
            })();
        </script>

        <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[var(--page)] text-[var(--text)] antialiased">
        <div class="flex h-screen overflow-hidden">

            <!-- Mobile sidebar overlay -->
            <div id="sidebar-overlay" class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-sm lg:hidden hidden"></div>

            <!-- Sidebar -->
            <aside id="sidebar"
                class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full transform bg-[var(--card)] border-r border-[var(--border-subtle)] transition-transform duration-200 ease-in-out lg:static lg:translate-x-0 flex flex-col">

                <div class="sidebar-header flex items-center gap-3 px-6 h-16 border-b border-[var(--border-subtle)] shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                        @if ($siteSettings->logo_url)
                            <img src="{{ $siteSettings->logo_url }}" alt="{{ $siteSettings->site_name ?? config('app.name') }}" class="h-9 w-auto max-w-[7rem] shrink-0 object-contain">
                        @else
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white shadow-sm shadow-brand-200">
                                <i data-lucide="message-circle" class="h-5 w-5"></i>
                            </div>
                        @endif
                        <div class="sidebar-label leading-tight min-w-0">
                            <p class="truncate text-sm font-bold text-[var(--text)]">{{ $siteSettings->site_name ?? config('app.name') }}</p>
                            <p class="text-xs text-[var(--muted)]">{{ Auth::user()->isSuperadmin() ? 'Süperadmin Paneli' : 'Kullanıcı Paneli' }}</p>
                        </div>
                    </a>
                    <button id="sidebar-close" class="ml-auto rounded-lg p-1.5 text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)] lg:hidden">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                @include('partials.sidebar')

                <!-- Sidebar profile dropdown -->
                <div class="relative border-t border-[var(--border-subtle)] p-4 shrink-0">
                    <button id="sidebar-profile-btn" type="button" title="{{ Auth::user()->name }}"
                        class="flex w-full items-center gap-3 rounded-xl bg-[var(--page)] p-3 text-left hover:bg-[var(--card2)] transition">
                        <x-avatar :user="Auth::user()" size="md" class="ring-2 ring-[var(--page)]" />
                        <div class="sidebar-label min-w-0 flex-1 leading-tight">
                            <p class="truncate text-sm font-semibold text-[var(--text)]">{{ Auth::user()->name }}</p>
                            <p class="truncate text-xs text-[var(--muted)]">{{ Auth::user()->email }}</p>
                        </div>
                        <i data-lucide="chevron-up" class="sidebar-label sidebar-profile-arrow h-4 w-4 shrink-0 text-[var(--muted)] transition-transform duration-200"></i>
                    </button>

                    <div id="sidebar-profile-menu"
                        class="absolute inset-x-4 bottom-full z-30 mb-2 hidden rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] p-1.5 shadow-lg shadow-black/40">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-[var(--text)] hover:bg-[var(--page)]">
                            <i data-lucide="user" class="h-4 w-4"></i> Profilim
                        </a>
                        <div class="my-1.5 h-px bg-[var(--card2)]"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-rose-500 hover:bg-rose-500/10">
                                <i data-lucide="log-out" class="h-4 w-4"></i> Çıkış Yap
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <!-- Main column -->
            <div class="flex flex-1 flex-col min-w-0">

                @php
                    $ownBot = Auth::user()->isSuperadmin() ? null : Auth::user()->client->bots()->first();
                @endphp

                <!-- Topbar -->
                <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-4 border-b border-[var(--border-subtle)] bg-[var(--card)]/80 px-4 backdrop-blur sm:px-6">
                    <button id="sidebar-open" class="rounded-lg p-2 text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)] lg:hidden">
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>

                    <button id="sidebar-collapse-toggle" title="Sidebar'ı daralt/genişlet" class="hidden rounded-lg p-2 text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)] lg:inline-flex">
                        <i data-lucide="panel-left-close" class="sidebar-collapse-icon-close h-5 w-5"></i>
                        <i data-lucide="panel-left-open" class="sidebar-collapse-icon-open hidden h-5 w-5"></i>
                    </button>

                    @if ($ownBot)
                        <div
                            class="ml-auto flex items-center gap-2.5 rounded-xl bg-[var(--page)] px-3 py-1.5"
                            x-data="{
                                active: {{ $ownBot->is_active ? 'true' : 'false' }},
                                loading: false,
                                toggle() {
                                    if (this.loading) return;
                                    this.loading = true;
                                    fetch('{{ route('bots.toggle-active', $ownBot) }}', {
                                        method: 'PATCH',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                            'Accept': 'application/json',
                                        },
                                    })
                                        .then(async (res) => {
                                            const data = await res.json();
                                            if (!res.ok) {
                                                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'bot-not-ready' }));
                                                return;
                                            }
                                            this.active = data.is_active;
                                        })
                                        .finally(() => { this.loading = false; });
                                }
                            }"
                        >
                            <span class="text-xs font-medium" :class="active ? 'text-emerald-400' : 'text-[var(--muted)]'" x-text="active ? 'Bot Aktif' : 'Bot Pasif'"></span>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="active"
                                :disabled="loading"
                                @click="toggle"
                                :class="active ? 'bg-emerald-500' : 'bg-[var(--card2)]'"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition disabled:cursor-not-allowed disabled:opacity-60"
                                title="Botu aktif/pasif yap"
                            >
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition" :class="active ? 'translate-x-6' : 'translate-x-1'"></span>
                            </button>
                        </div>
                    @endif

                    <button
                        type="button"
                        x-data="{ dark: document.documentElement.classList.contains('dark') }"
                        x-on:click="
                            dark = !dark;
                            document.documentElement.classList.toggle('dark', dark);
                            localStorage.setItem('theme', dark ? 'dark' : 'light');
                        "
                        class="{{ $ownBot ? 'ml-2.5' : 'ml-auto' }} rounded-xl p-2.5 text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)]"
                        title="Tema değiştir"
                    >
                        <i data-lucide="moon" class="h-5 w-5" x-show="!dark" x-cloak></i>
                        <i data-lucide="sun" class="h-5 w-5" x-show="dark" x-cloak></i>
                    </button>

                    <!-- Topbar profile dropdown -->
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open"
                            class="flex items-center gap-2 rounded-xl p-1.5 pr-2.5 text-left transition hover:bg-[var(--card2)]">
                            <x-avatar :user="Auth::user()" size="sm" />
                            <span class="hidden max-w-[10rem] truncate text-sm font-semibold text-[var(--text)] sm:inline">{{ Auth::user()->name }}</span>
                            <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-[var(--muted)] transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                        </button>

                        <div x-show="open" x-cloak x-transition
                            class="absolute right-0 z-30 mt-2 w-48 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] p-1.5 shadow-lg shadow-black/40">
                            <div class="px-3 py-2">
                                <p class="truncate text-sm font-semibold text-[var(--text)]">{{ Auth::user()->name }}</p>
                                <p class="truncate text-xs text-[var(--muted)]">{{ Auth::user()->email }}</p>
                            </div>
                            <div class="my-1.5 h-px bg-[var(--card2)]"></div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-[var(--text)] hover:bg-[var(--page)]">
                                <i data-lucide="user" class="h-4 w-4"></i> Profilim
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-rose-500 hover:bg-rose-500/10">
                                    <i data-lucide="log-out" class="h-4 w-4"></i> Çıkış Yap
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <!-- Page Heading -->
                @isset($header)
                    <div class="border-b border-[var(--border-subtle)] bg-[var(--card)] px-4 py-4 sm:px-6">
                        {{ $header }}
                    </div>
                @endisset

                {{-- Faz 3a (K6): deneme süresi şeridi --}}
                @php($trialSubscription = auth()->user()?->client?->subscription)
                @if ($trialSubscription?->onTrial() && ! request()->routeIs('panel.subscription.*'))
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-500/20 bg-amber-500/10 px-4 py-2 text-xs text-amber-400 sm:px-6">
                        <span>
                            Ücretsiz deneme: {{ \App\Services\Billing\SubscriptionLifecycle::daysLeft($trialSubscription->trial_ends_at) }} gün kaldı
                            ({{ $trialSubscription->trial_ends_at->format('d.m.Y') }}).
                        </span>
                        <a href="{{ route('panel.subscription.checkout') }}" class="font-semibold underline underline-offset-2">Plan seç</a>
                    </div>
                @endif

                <!-- Page Content -->
                <main class="flex-1 overflow-y-auto p-4 sm:p-6">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @if ($ownBot)
            <x-modal name="bot-not-ready" maxWidth="sm">
                <div class="p-6 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-500/10 text-amber-400">
                        <i data-lucide="alert-triangle" class="h-7 w-7"></i>
                    </div>
                    <h2 class="mt-4 text-lg font-semibold text-[var(--text)]">Bot henüz yayına hazır değil</h2>
                    <p class="mt-2 text-sm text-[var(--muted)]">
                        Botu aktif etmeden önce soru akışına en az bir soru eklemeli ve
                        bunlardan birini e-posta tipinde yapmalısınız — aksi halde
                        ziyaretçiye hazırlanan teklif hiçbir zaman gönderilemez.
                    </p>
                    <div class="mt-6 flex flex-col-reverse justify-center gap-2.5 sm:flex-row">
                        <x-secondary-button x-on:click="$dispatch('close')">Anladım</x-secondary-button>
                        <a href="{{ route('bots.flow.edit', $ownBot) }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                            <i data-lucide="workflow" class="h-4 w-4"></i> Soru Akışına Git
                        </a>
                    </div>
                </div>
            </x-modal>
        @endif

        <script>
            lucide.createIcons();

            // Mobile sidebar toggle
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const openBtn = document.getElementById('sidebar-open');
            const closeBtn = document.getElementById('sidebar-close');
            function openSidebar() { sidebar.classList.remove('-translate-x-full'); overlay.classList.remove('hidden'); }
            function closeSidebar() { sidebar.classList.add('-translate-x-full'); overlay.classList.add('hidden'); }
            openBtn?.addEventListener('click', openSidebar);
            closeBtn?.addEventListener('click', closeSidebar);
            overlay?.addEventListener('click', closeSidebar);

            // Sidebar daraltma (yalnızca masaüstü) — tercih localStorage'da
            // tutulur, <head>'deki FOUC script'i sonraki sayfa yüklemelerinde
            // zıplama olmadan aynı hali önceden uygular.
            const collapseToggle = document.getElementById('sidebar-collapse-toggle');
            // lucide.createIcons() yukarıda çağrıldığı an <i data-lucide> etiketlerini
            // <svg>'ye çeviriyor (orijinal <i> DOM'dan siliniyor) — bu yüzden
            // ikonu tek bir <i>'nin data-lucide özniteliğini değiştirip yeniden
            // createIcons() çağırarak "değiştirmeye" çalışmak işe yaramıyordu
            // (querySelector('i') zaten hep null dönüyordu, sidebar genişliği
            // değişiyordu ama ikon hiç değişmediği için buton "çalışmıyor" gibi
            // görünüyordu). Bunun yerine iki ayrı ikon konup class ile gizlenip
            // gösteriliyor — lucide dönüşümünden sonra bile class'lar üzerinde kalıyor.
            function applyCollapsed(collapsed) {
                sidebar.classList.toggle('sidebar-collapsed', collapsed);
                // <head>'deki FOUC script'i sadece İLK render'dan önce bu class'ı
                // ekliyor, hiç kaldırmıyor — genişletme tıklamasında bu class
                // <html>'de takılı kalırsa CSS'teki `html.sidebar-collapsed-init
                // #sidebar` seçicisi hâlâ eşleşip sidebar'ı daralmış göstermeye
                // devam ediyordu (butonun "tutarsız çalışması"nın kök nedeni).
                // Burada da senkron tutuluyor.
                document.documentElement.classList.toggle('sidebar-collapsed-init', collapsed);
                collapseToggle?.querySelector('.sidebar-collapse-icon-close')?.classList.toggle('hidden', collapsed);
                collapseToggle?.querySelector('.sidebar-collapse-icon-open')?.classList.toggle('hidden', !collapsed);
            }
            applyCollapsed(localStorage.getItem('sidebar-collapsed') === 'true');
            collapseToggle?.addEventListener('click', () => {
                const collapsed = !sidebar.classList.contains('sidebar-collapsed');
                localStorage.setItem('sidebar-collapsed', collapsed ? 'true' : 'false');
                applyCollapsed(collapsed);
            });

            // Sidebar profile dropdown
            const sidebarProfileBtn = document.getElementById('sidebar-profile-btn');
            const sidebarProfileMenu = document.getElementById('sidebar-profile-menu');
            const sidebarProfileArrow = sidebarProfileBtn?.querySelector('.sidebar-profile-arrow');
            sidebarProfileBtn?.addEventListener('click', (e) => {
                e.stopPropagation();
                const open = sidebarProfileMenu.classList.contains('hidden');
                sidebarProfileMenu.classList.toggle('hidden', !open);
                sidebarProfileArrow?.classList.toggle('rotate-180', open);
            });
            document.addEventListener('click', (e) => {
                if (!sidebarProfileMenu?.contains(e.target) && !sidebarProfileBtn?.contains(e.target)) {
                    sidebarProfileMenu?.classList.add('hidden');
                    sidebarProfileArrow?.classList.remove('rotate-180');
                }
            });
        </script>

        @stack('scripts')
    </body>
</html>
