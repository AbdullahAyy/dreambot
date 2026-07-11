<!DOCTYPE html>
<html lang="tr" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    @php
        $siteSettings = \App\Models\SiteSetting::current();
        $pageTitle = $siteSettings->meta_title ?: ($siteSettings->site_name ? $siteSettings->site_name.' · Web Sitenize AI Destekli Otomatik Teklif Sistemi' : 'NV Agent · Web Sitenize AI Destekli Otomatik Teklif Sistemi');
        $pageDescription = $siteSettings->meta_description ?: 'NV Agent; müşteri sitenize gömülen sohbet widget\'ı ile ziyaretçilerden bilgi toplayan, Claude AI ile otomatik teklif üreten ve e-posta ile gönderen ajans platformudur.';
    @endphp

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}" />
    @if ($siteSettings->favicon_url)
        <link rel="icon" href="{{ $siteSettings->favicon_url }}">
    @endif

    <meta property="og:title" content="{{ $pageTitle }}" />
    <meta property="og:description" content="{{ $pageDescription }}" />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ url('/') }}" />
    @if ($siteSettings->og_image_url)
        <meta property="og:image" content="{{ $siteSettings->og_image_url }}" />
    @endif
    <meta name="twitter:card" content="summary_large_image" />

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=nunito:400,500,600,700,800|syne:600,700,800&display=swap" rel="stylesheet" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Nunito', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        heading: ['Syne', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f4f2ff', 100: '#ebe6ff', 200: '#d9d0ff', 300: '#bfadff',
                            400: '#9b7dff', 500: '#7c5cfc', 600: '#6a45f5', 700: '#5935d1',
                            800: '#4729a8', 900: '#362080',
                        },
                    },
                },
            },
        };
    </script>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>

    <style>
        {{-- Landing sayfası eskiden hep sabit koyu temaydı; artık --page/--card
             vb. değişkenlerin varsayılanı (light) burada, koyu değerler ise
             sistem/tarayıcı tercihine göre (prefers-color-scheme) otomatik
             devreye giriyor — panel içindeki manuel tema toggle'ından
             (localStorage 'theme') kasıtlı olarak bağımsız, bkz. guest.blade.php'deki
             aynı yaklaşım. --}}
        :root {
            --page: #f8fafc;
            --card: #ffffff;
            --card2: #f1f5f9;
            --text: #1e293b;
            --muted: #64748b;
            --border-subtle: rgba(15, 23, 42, 0.08);
            --accent-strong: #5935d1;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --page: #0f1018;
                --card: #14151f;
                --card2: #1a1b28;
                --text: #f1f5f9;
                --muted: #94a3b8;
                --border-subtle: rgba(255, 255, 255, 0.07);
                --accent-strong: #bfadff;
            }
        }
        body { font-family: 'Nunito', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Syne', sans-serif; }

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(124, 92, 252, 0.3); border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(124, 92, 252, 0.5); }

        .faq-answer { display: grid; grid-template-rows: 0fr; transition: grid-template-rows 0.25s ease; }
        .faq-answer > div { overflow: hidden; }
        .faq-item[data-open="true"] .faq-answer { grid-template-rows: 1fr; }
        .faq-item[data-open="true"] .faq-chevron { transform: rotate(180deg); }

        .glow { filter: blur(90px); }
    </style>
</head>
<body class="bg-[var(--page)] text-[var(--text)] antialiased">

    <!-- Navbar -->
    <header class="sticky top-0 z-40 border-b border-[var(--border-subtle)] bg-[var(--page)]/80 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
            <a href="#top" class="flex items-center gap-2.5">
                @if ($siteSettings->logo_url)
                    <img src="{{ $siteSettings->logo_url }}" alt="{{ $siteSettings->site_name ?? 'NV Agent' }}" class="h-9 w-auto max-w-[8rem] object-contain">
                @else
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-500 text-white shadow-sm shadow-brand-500/30">
                        <i data-lucide="message-circle" class="h-5 w-5"></i>
                    </div>
                @endif
                <span class="text-base font-bold text-[var(--text)]">{{ $siteSettings->site_name ?? 'NV Agent' }}</span>
            </a>

            <nav class="ml-6 hidden items-center gap-1 lg:flex">
                <a href="#ozellikler" class="rounded-lg px-3 py-2 text-sm font-medium text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)]">Özellikler</a>
                <a href="#nasil-calisir" class="rounded-lg px-3 py-2 text-sm font-medium text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)]">Nasıl Çalışır</a>
                <a href="#fiyatlandirma" class="rounded-lg px-3 py-2 text-sm font-medium text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)]">Fiyatlandırma</a>
                <a href="#sss" class="rounded-lg px-3 py-2 text-sm font-medium text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)]">SSS</a>
            </nav>

            <div class="ml-auto hidden items-center gap-2 lg:flex">
                @auth
                    <a href="{{ url('/dashboard') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)]">Panele Git</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-[var(--muted)] hover:bg-[var(--card2)] hover:text-[var(--text)]">Giriş Yap</a>
                    @endif
                @endauth
                <a href="#iletisim" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-500/30 transition hover:bg-brand-600">
                    Demo Talep Edin <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>

            <button id="mobile-menu-btn" type="button" class="ml-auto rounded-lg p-2 text-[var(--muted)] hover:bg-[var(--card2)] lg:hidden">
                <i data-lucide="menu" class="h-6 w-6"></i>
            </button>
        </div>

        <!-- Mobile nav -->
        <div id="mobile-menu" class="hidden border-t border-[var(--border-subtle)] bg-[var(--page)] px-4 py-3 lg:hidden">
            <nav class="flex flex-col gap-1">
                <a href="#ozellikler" class="rounded-lg px-3 py-2.5 text-sm font-medium text-[var(--muted)] hover:bg-[var(--card2)]">Özellikler</a>
                <a href="#nasil-calisir" class="rounded-lg px-3 py-2.5 text-sm font-medium text-[var(--muted)] hover:bg-[var(--card2)]">Nasıl Çalışır</a>
                <a href="#fiyatlandirma" class="rounded-lg px-3 py-2.5 text-sm font-medium text-[var(--muted)] hover:bg-[var(--card2)]">Fiyatlandırma</a>
                <a href="#sss" class="rounded-lg px-3 py-2.5 text-sm font-medium text-[var(--muted)] hover:bg-[var(--card2)]">SSS</a>
                <div class="my-2 h-px bg-[var(--border-subtle)]"></div>
                @auth
                    <a href="{{ url('/dashboard') }}" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-[var(--muted)] hover:bg-[var(--card2)]">Panele Git</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-[var(--muted)] hover:bg-[var(--card2)]">Giriş Yap</a>
                    @endif
                @endauth
                <a href="#iletisim" class="flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-500/30">
                    Demo Talep Edin <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </nav>
        </div>
    </header>

    <main id="top">

        <!-- Hero -->
        <section class="relative overflow-hidden">
            <div class="glow pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-brand-600/25"></div>
            <div class="glow pointer-events-none absolute -left-40 top-72 h-96 w-96 rounded-full bg-brand-900/40"></div>

            <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:items-center lg:gap-8 lg:px-8 lg:py-24">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-brand-500/30 bg-brand-500/10 px-3.5 py-1.5 text-xs font-semibold text-[var(--accent-strong)]">
                        <i data-lucide="sparkles" class="h-3.5 w-3.5"></i> Claude AI destekli otomatik teklif motoru
                    </span>

                    <h1 class="mt-5 text-4xl font-bold leading-tight tracking-tight text-[var(--text)] sm:text-5xl lg:text-[3.25rem]">
                        Web sitenizi 7/24 çalışan bir <span class="bg-gradient-to-r from-brand-400 to-brand-200 bg-clip-text text-transparent">teklif makinesine</span> dönüştürün
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-[var(--muted)] sm:text-lg">
                        NV Agent, müşteri sitenize gömülen akıllı bir sohbet widget'ı ile ziyaretçilerden bilgi toplar,
                        Claude AI ile saniyeler içinde kişiselleştirilmiş bir teklif oluşturur ve otomatik e-posta ile gönderir.
                        Siz uyurken bile hiçbir fırsatı kaçırmayın.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="#iletisim" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-3.5 text-sm font-semibold text-white shadow-md shadow-brand-500/30 transition hover:bg-brand-600 active:bg-brand-700">
                            Demo Talep Edin <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </a>
                        <a href="#nasil-calisir" class="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-6 py-3.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--card2)]">
                            <i data-lucide="play-circle" class="h-4 w-4"></i> Nasıl çalıştığını gör
                        </a>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-[var(--muted)]">
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="check" class="h-3.5 w-3.5 text-brand-400"></i> Tek satır embed kodu</span>
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="check" class="h-3.5 w-3.5 text-brand-400"></i> Kendi soru akışınızı tasarlayın</span>
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="check" class="h-3.5 w-3.5 text-brand-400"></i> Claude Sonnet &amp; Haiku desteği</span>
                    </div>
                </div>

                <!-- Hero visual -->
                <div class="relative">
                    <div class="glow pointer-events-none absolute -inset-4 rounded-[2rem] bg-gradient-to-br from-brand-600/30 to-brand-900/30"></div>

                    <div class="relative rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-2 shadow-2xl shadow-black/50">
                        <div class="flex items-center gap-1.5 rounded-t-xl px-3 py-2.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-rose-400/70"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-400/70"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400/70"></span>
                            <span class="ml-2 flex h-6 flex-1 max-w-[220px] items-center rounded-md bg-[var(--card2)] px-3 text-[11px] text-[var(--muted)]">musteri-sitesi.com</span>
                        </div>
                        <img src="https://placehold.co/960x640/1a1b28/7c5cfc?text=Widget+Demo+Gorseli&font=raleway" alt="NV Agent chatbot widget önizlemesi" class="w-full rounded-lg" />
                    </div>

                    <!-- Floating badge: offer sent -->
                    <div class="absolute -left-6 -bottom-6 hidden items-center gap-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-3.5 shadow-lg shadow-black/40 sm:flex">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-400"><i data-lucide="mail-check" class="h-5 w-5"></i></span>
                        <div class="leading-tight">
                            <p class="text-sm font-semibold text-[var(--text)]">Teklif gönderildi</p>
                            <p class="text-xs text-[var(--muted)]">Oturum #4821 · az önce</p>
                        </div>
                    </div>

                    <!-- Floating badge: conversion stat -->
                    <div class="absolute -right-4 -top-4 hidden items-center gap-2 rounded-xl border border-brand-500/30 bg-[var(--card)] px-3.5 py-2.5 shadow-lg shadow-black/40 sm:flex">
                        <i data-lucide="trending-up" class="h-4 w-4 text-brand-400"></i>
                        <span class="text-xs font-semibold text-[var(--text)]">%38 dönüşüm artışı</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Social proof strip -->
        <section class="border-y border-[var(--border-subtle)] bg-[var(--card)]/40 py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-center text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Ajanslar ve işletmeler teklif sürecini NV Agent ile otomatikleştiriyor</p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-x-8 gap-y-4 opacity-70">
                    <img src="https://placehold.co/140x40/14151f/64748b?text=Ajans+A" alt="Referans logo" class="h-8 w-auto rounded-md" />
                    <img src="https://placehold.co/140x40/14151f/64748b?text=Ajans+B" alt="Referans logo" class="h-8 w-auto rounded-md" />
                    <img src="https://placehold.co/140x40/14151f/64748b?text=Marka+C" alt="Referans logo" class="h-8 w-auto rounded-md" />
                    <img src="https://placehold.co/140x40/14151f/64748b?text=Marka+D" alt="Referans logo" class="h-8 w-auto rounded-md" />
                    <img src="https://placehold.co/140x40/14151f/64748b?text=Studio+E" alt="Referans logo" class="h-8 w-auto rounded-md" />
                </div>
            </div>
        </section>

        <!-- Features -->
        <section id="ozellikler" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-3.5 py-1.5 text-xs font-semibold text-[var(--accent-strong)]">Özellikler</span>
                <h2 class="mt-4 text-3xl font-bold tracking-tight text-[var(--text)] sm:text-4xl">Teklif sürecinizi uçtan uca otomatikleştirin</h2>
                <p class="mt-3 text-base leading-relaxed text-[var(--muted)]">Ziyaretçi karşılamadan teklifin gönderilmesine kadar tüm akışı tek platformda birleştirin.</p>
            </div>

            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6 transition hover:border-brand-500/40 hover:shadow-lg hover:shadow-black/30">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-500/10 text-brand-400"><i data-lucide="workflow" class="h-5 w-5"></i></span>
                    <h3 class="mt-4 text-base font-semibold text-[var(--text)]">Özelleştirilebilir Soru Akışı</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--muted)]">Sürükle-bırak akış editörüyle her müşteri sitesi için farklı sorular ve senaryolar tasarlayın.</p>
                </div>
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6 transition hover:border-brand-500/40 hover:shadow-lg hover:shadow-black/30">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-500/10 text-brand-400"><i data-lucide="bot" class="h-5 w-5"></i></span>
                    <h3 class="mt-4 text-base font-semibold text-[var(--text)]">Claude AI ile Anlık Teklif</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--muted)]">Toplanan yanıtlar Claude Sonnet/Haiku ile analiz edilir, saniyeler içinde kişiselleştirilmiş bir teklif metni üretilir.</p>
                </div>
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6 transition hover:border-brand-500/40 hover:shadow-lg hover:shadow-black/30">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-500/10 text-brand-400"><i data-lucide="mail-check" class="h-5 w-5"></i></span>
                    <h3 class="mt-4 text-base font-semibold text-[var(--text)]">Otomatik E-posta Gönderimi</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--muted)]">Oluşturulan teklif, markanıza uygun bir şablonla anında ziyaretçiye ve ekibinize e-posta ile ulaşır.</p>
                </div>
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6 transition hover:border-brand-500/40 hover:shadow-lg hover:shadow-black/30">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-500/10 text-brand-400"><i data-lucide="code-2" class="h-5 w-5"></i></span>
                    <h3 class="mt-4 text-base font-semibold text-[var(--text)]">Tek Satırla Kolay Kurulum</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--muted)]">İzole bir iframe içinde çalışan widget, tek bir script etiketiyle dakikalar içinde canlıya alınır.</p>
                </div>
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6 transition hover:border-brand-500/40 hover:shadow-lg hover:shadow-black/30">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-500/10 text-brand-400"><i data-lucide="building-2" class="h-5 w-5"></i></span>
                    <h3 class="mt-4 text-base font-semibold text-[var(--text)]">Çoklu Müşteri Yönetimi</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--muted)]">Ajanslar için çok kiracılı yapı: tek panelden onlarca müşteri botunu ayrı ayrı yönetin.</p>
                </div>
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6 transition hover:border-brand-500/40 hover:shadow-lg hover:shadow-black/30">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-500/10 text-brand-400"><i data-lucide="bar-chart-3" class="h-5 w-5"></i></span>
                    <h3 class="mt-4 text-base font-semibold text-[var(--text)]">Detaylı Huni Raporları</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--muted)]">Site ziyaretinden gönderilen teklife kadar tüm dönüşüm hunisini gerçek zamanlı izleyin.</p>
                </div>
            </div>
        </section>

        <!-- How it works -->
        <section id="nasil-calisir" class="border-y border-[var(--border-subtle)] bg-[var(--card)]/40 py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-3.5 py-1.5 text-xs font-semibold text-[var(--accent-strong)]">Nasıl Çalışır</span>
                    <h2 class="mt-4 text-3xl font-bold tracking-tight text-[var(--text)] sm:text-4xl">Dört adımda teklif ziyaretçiye ulaşır</h2>
                    <p class="mt-3 text-base leading-relaxed text-[var(--muted)]">Kurulum dakikalar sürer; karmaşık entegrasyonlara ya da teknik bilgiye gerek yoktur.</p>
                </div>

                <div class="relative mt-14 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="hidden border-t-2 border-dashed border-brand-500/25 lg:absolute lg:inset-x-16 lg:top-7 lg:block"></div>

                    <div class="relative text-center">
                        <div class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500 text-white shadow-md shadow-brand-500/30">
                            <i data-lucide="message-circle-question" class="h-6 w-6"></i>
                            <span class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border-2 border-[var(--page)] bg-[var(--text)] text-[11px] font-bold text-[var(--page)]">1</span>
                        </div>
                        <h3 class="mt-5 text-base font-semibold text-[var(--text)]">Ziyaretçi sohbeti başlatır</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-[var(--muted)]">Chat balonu açıldığında, sizin belirlediğiniz karşılama mesajıyla widget devreye girer.</p>
                    </div>

                    <div class="relative text-center">
                        <div class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500 text-white shadow-md shadow-brand-500/30">
                            <i data-lucide="list-checks" class="h-6 w-6"></i>
                            <span class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border-2 border-[var(--page)] bg-[var(--text)] text-[11px] font-bold text-[var(--page)]">2</span>
                        </div>
                        <h3 class="mt-5 text-base font-semibold text-[var(--text)]">Sorulara yanıt verir</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-[var(--muted)]">Ziyaretçi, işletmenize özel tasarladığınız akışta ihtiyaç ve bütçe bilgilerini paylaşır.</p>
                    </div>

                    <div class="relative text-center">
                        <div class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500 text-white shadow-md shadow-brand-500/30">
                            <i data-lucide="sparkles" class="h-6 w-6"></i>
                            <span class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border-2 border-[var(--page)] bg-[var(--text)] text-[11px] font-bold text-[var(--page)]">3</span>
                        </div>
                        <h3 class="mt-5 text-base font-semibold text-[var(--text)]">Claude AI teklifi hazırlar</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-[var(--muted)]">Toplanan yanıtlar Claude API'ye gönderilir, saniyeler içinde kişiselleştirilmiş bir teklif metni oluşturulur.</p>
                    </div>

                    <div class="relative text-center">
                        <div class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500 text-white shadow-md shadow-brand-500/30">
                            <i data-lucide="send" class="h-6 w-6"></i>
                            <span class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border-2 border-[var(--page)] bg-[var(--text)] text-[11px] font-bold text-[var(--page)]">4</span>
                        </div>
                        <h3 class="mt-5 text-base font-semibold text-[var(--text)]">Teklif otomatik gönderilir</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-[var(--muted)]">Hazırlanan teklif e-posta ile ziyaretçiye iletilir, siz de sonucu panelden anında görürsünüz.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Live analytics / funnel graphic -->
        <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-3.5 py-1.5 text-xs font-semibold text-[var(--accent-strong)]">Analitik</span>
                <h2 class="mt-4 text-3xl font-bold tracking-tight text-[var(--text)] sm:text-4xl">Panelinizde gerçek zamanlı raporlama</h2>
                <p class="mt-3 text-base leading-relaxed text-[var(--muted)]">Her ziyaretin nereye kadar ilerlediğini, hangi aşamada kaybolduğunu tek bakışta görün.</p>
            </div>

            <div class="mx-auto mt-12 max-w-4xl">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-5 shadow-sm shadow-black/10">
                        <p class="text-xs font-medium text-[var(--muted)]">Bu Ay Oturum</p>
                        <p class="mt-1 text-2xl font-bold text-[var(--text)]">1.240</p>
                    </div>
                    <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-5 shadow-sm shadow-black/10">
                        <p class="text-xs font-medium text-[var(--muted)]">Tamamlanma Oranı</p>
                        <p class="mt-1 text-2xl font-bold text-[var(--text)]">%41</p>
                    </div>
                    <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-5 shadow-sm shadow-black/10">
                        <p class="text-xs font-medium text-[var(--muted)]">Gönderilen Teklif</p>
                        <p class="mt-1 text-2xl font-bold text-[var(--text)]">268</p>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    <!-- Funnel -->
                    <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6 shadow-sm shadow-black/10">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Bu Ayki Huni</h3>
                        <div class="mt-4 space-y-3">
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="text-[var(--muted)]">Site Ziyareti</span>
                                    <span class="font-semibold text-[var(--text)]">1.240</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-[var(--card2)]">
                                    <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-400" style="width: 100%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="text-[var(--muted)]">Widget Açılma</span>
                                    <span class="font-semibold text-[var(--text)]">612</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-[var(--card2)]">
                                    <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-400" style="width: 49%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="text-[var(--muted)]">Tamamlanan</span>
                                    <span class="font-semibold text-[var(--text)]">301</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-[var(--card2)]">
                                    <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-400" style="width: 24%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="text-[var(--muted)]">Teklif Gönderildi</span>
                                    <span class="font-semibold text-[var(--text)]">268</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-[var(--card2)]">
                                    <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-400" style="width: 22%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Weekly bar chart -->
                    <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6 shadow-sm shadow-black/10">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Haftalık Teklif Hacmi</h3>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold text-emerald-400"><i data-lucide="trending-up" class="h-3 w-3"></i> %8</span>
                        </div>
                        <div class="mt-6 flex items-end gap-2.5" style="height: 8rem;">
                            <div class="flex w-full flex-col items-center gap-2">
                                <div class="w-full rounded-t-md bg-brand-500/25" style="height: 2.5rem"></div>
                                <span class="text-[10px] text-[var(--muted)]">Pzt</span>
                            </div>
                            <div class="flex w-full flex-col items-center gap-2">
                                <div class="w-full rounded-t-md bg-brand-500/40" style="height: 4rem"></div>
                                <span class="text-[10px] text-[var(--muted)]">Sal</span>
                            </div>
                            <div class="flex w-full flex-col items-center gap-2">
                                <div class="w-full rounded-t-md bg-brand-500/40" style="height: 3.2rem"></div>
                                <span class="text-[10px] text-[var(--muted)]">Çar</span>
                            </div>
                            <div class="flex w-full flex-col items-center gap-2">
                                <div class="w-full rounded-t-md bg-gradient-to-t from-brand-600 to-brand-400" style="height: 6.2rem"></div>
                                <span class="text-[10px] text-[var(--muted)]">Per</span>
                            </div>
                            <div class="flex w-full flex-col items-center gap-2">
                                <div class="w-full rounded-t-md bg-brand-500/40" style="height: 3.6rem"></div>
                                <span class="text-[10px] text-[var(--muted)]">Cum</span>
                            </div>
                            <div class="flex w-full flex-col items-center gap-2">
                                <div class="w-full rounded-t-md bg-brand-500/25" style="height: 2.2rem"></div>
                                <span class="text-[10px] text-[var(--muted)]">Cmt</span>
                            </div>
                            <div class="flex w-full flex-col items-center gap-2">
                                <div class="w-full rounded-t-md bg-brand-500/25" style="height: 1.8rem"></div>
                                <span class="text-[10px] text-[var(--muted)]">Paz</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Product screenshots -->
        <section class="border-y border-[var(--border-subtle)] bg-[var(--card)]/40 py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-3.5 py-1.5 text-xs font-semibold text-[var(--accent-strong)]">Ürün</span>
                    <h2 class="mt-4 text-3xl font-bold tracking-tight text-[var(--text)] sm:text-4xl">Ürünü yakından inceleyin</h2>
                    <p class="mt-3 text-base leading-relaxed text-[var(--muted)]">Ajans panelinden müşteri sitesindeki widget'a kadar tüm deneyim.</p>
                </div>

                <div class="mt-12 grid gap-6 lg:grid-cols-2">
                    <div class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] shadow-lg shadow-black/20">
                        <div class="flex items-center gap-1.5 border-b border-[var(--border-subtle)] px-4 py-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-rose-400/70"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-400/70"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400/70"></span>
                            <span class="ml-3 text-xs font-medium text-[var(--muted)]">Ajans Paneli</span>
                        </div>
                        <img src="https://placehold.co/960x640/1a1b28/7c5cfc?text=Panel+Ekran+Goruntusu&font=raleway" alt="Ajans paneli ekran görüntüsü" class="w-full" />
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] shadow-lg shadow-black/20">
                        <div class="flex items-center gap-1.5 border-b border-[var(--border-subtle)] px-4 py-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-rose-400/70"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-400/70"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400/70"></span>
                            <span class="ml-3 text-xs font-medium text-[var(--muted)]">Chatbot Widget</span>
                        </div>
                        <img src="https://placehold.co/960x640/1a1b28/7c5cfc?text=Widget+Ekran+Goruntusu&font=raleway" alt="Chatbot widget ekran görüntüsü" class="w-full" />
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials -->
        <section id="yorumlar" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-3.5 py-1.5 text-xs font-semibold text-[var(--accent-strong)]">Yorumlar</span>
                <h2 class="mt-4 text-3xl font-bold tracking-tight text-[var(--text)] sm:text-4xl">Ajanslar NV Agent hakkında ne diyor?</h2>
            </div>

            <div class="mt-12 grid gap-5 lg:grid-cols-3">
                <figure class="flex flex-col rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6">
                    <div class="flex gap-0.5 text-amber-400">
                        <i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i>
                    </div>
                    <blockquote class="mt-4 flex-1 text-sm leading-relaxed text-[var(--muted)]">"NV Agent sayesinde müşteri sitelerimizden gelen ilk temas artık dakikalar içinde teklife dönüşüyor. Satış ekibimiz sadece sıcak fırsatlarla ilgileniyor."</blockquote>
                    <figcaption class="mt-5 flex items-center gap-3">
                        <img src="https://placehold.co/64x64/1a1b28/bfadff?text=EA" alt="" class="h-10 w-10 rounded-full object-cover" />
                        <div class="leading-tight">
                            <p class="text-sm font-semibold text-[var(--text)]">Elif Aksoy</p>
                            <p class="text-xs text-[var(--muted)]">Kurucu Ortak, Piksel Dijital Ajans</p>
                        </div>
                    </figcaption>
                </figure>

                <figure class="flex flex-col rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6">
                    <div class="flex gap-0.5 text-amber-400">
                        <i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i>
                    </div>
                    <blockquote class="mt-4 flex-1 text-sm leading-relaxed text-[var(--muted)]">"20'den fazla müşteri sitesini tek panelden yönetiyoruz. Her müşteri için ayrı soru akışı kurabilmek işimizi inanılmaz kolaylaştırdı."</blockquote>
                    <figcaption class="mt-5 flex items-center gap-3">
                        <img src="https://placehold.co/64x64/1a1b28/bfadff?text=MY" alt="" class="h-10 w-10 rounded-full object-cover" />
                        <div class="leading-tight">
                            <p class="text-sm font-semibold text-[var(--text)]">Mehmet Can Yıldız</p>
                            <p class="text-xs text-[var(--muted)]">Operasyon Direktörü, Vertex Ajans</p>
                        </div>
                    </figcaption>
                </figure>

                <figure class="flex flex-col rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-6">
                    <div class="flex gap-0.5 text-amber-400">
                        <i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i><i data-lucide="star" class="h-4 w-4 fill-current"></i>
                    </div>
                    <blockquote class="mt-4 flex-1 text-sm leading-relaxed text-[var(--muted)]">"Claude'un ürettiği teklif metinleri gerçekten kişiselleştirilmiş hissettiriyor. Dönüşüm oranımız ilk ayda belirgin şekilde arttı."</blockquote>
                    <figcaption class="mt-5 flex items-center gap-3">
                        <img src="https://placehold.co/64x64/1a1b28/bfadff?text=ZA" alt="" class="h-10 w-10 rounded-full object-cover" />
                        <div class="leading-tight">
                            <p class="text-sm font-semibold text-[var(--text)]">Zeynep Arslan</p>
                            <p class="text-xs text-[var(--muted)]">Pazarlama Yöneticisi, NovaWeb</p>
                        </div>
                    </figcaption>
                </figure>
            </div>
        </section>

        <!-- Pricing -->
        <section id="fiyatlandirma" class="border-y border-[var(--border-subtle)] bg-[var(--card)]/40 py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-3.5 py-1.5 text-xs font-semibold text-[var(--accent-strong)]">Fiyatlandırma</span>
                    <h2 class="mt-4 text-3xl font-bold tracking-tight text-[var(--text)] sm:text-4xl">İhtiyacınıza uygun planı seçin</h2>
                    <p class="mt-3 text-base leading-relaxed text-[var(--muted)]">Tüm planlarda kurulum desteği dahildir, istediğiniz zaman yükseltin ya da iptal edin.</p>
                </div>

                <div class="mx-auto mt-12 grid max-w-5xl gap-6 lg:grid-cols-3">
                    <!-- Starter -->
                    <div class="flex flex-col rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-7">
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-[var(--muted)]">Başlangıç</h3>
                        <p class="mt-3 flex items-baseline gap-1"><span class="text-4xl font-extrabold text-[var(--text)]">Ücretsiz</span></p>
                        <p class="mt-1 text-sm text-[var(--muted)]">Tek site denemesi için</p>
                        <ul class="mt-6 space-y-3 text-sm text-[var(--muted)]">
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> 1 aktif bot</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Ayda 50 teklife kadar</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Temel soru akışı</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> E-posta desteği</li>
                        </ul>
                        <a href="#iletisim" class="mt-8 flex items-center justify-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--card2)]/70">Ücretsiz Başla</a>
                    </div>

                    <!-- Agency (highlighted) -->
                    <div class="relative flex flex-col rounded-2xl border-2 border-brand-500 bg-[var(--card)] p-7 shadow-xl shadow-brand-900/40">
                        <span class="absolute -top-3.5 left-1/2 -translate-x-1/2 rounded-full bg-brand-500 px-3.5 py-1 text-xs font-semibold text-white shadow-sm shadow-brand-500/30">En Popüler</span>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-[var(--accent-strong)]">Ajans</h3>
                        <p class="mt-3 flex items-baseline gap-1"><span class="text-4xl font-extrabold text-[var(--text)]">₺990</span><span class="text-sm font-medium text-[var(--muted)]">/ay</span></p>
                        <p class="mt-1 text-sm text-[var(--muted)]">Büyüyen ajanslar için</p>
                        <ul class="mt-6 space-y-3 text-sm text-[var(--muted)]">
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> 5 aktif bota kadar</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Sınırsız teklif</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Özel soru akışı editörü</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Gelişmiş huni raporları</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Öncelikli destek</li>
                        </ul>
                        <a href="#iletisim" class="mt-8 flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-500/30 transition hover:bg-brand-600">Demo Talep Edin</a>
                    </div>

                    <!-- Enterprise -->
                    <div class="flex flex-col rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)] p-7">
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-[var(--muted)]">Kurumsal</h3>
                        <p class="mt-3 flex items-baseline gap-1"><span class="text-4xl font-extrabold text-[var(--text)]">Bize Ulaşın</span></p>
                        <p class="mt-1 text-sm text-[var(--muted)]">Büyük ajans ve markalar için</p>
                        <ul class="mt-6 space-y-3 text-sm text-[var(--muted)]">
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Ajans planındaki her şey</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Sınırsız bot</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> Özel entegrasyonlar</li>
                            <li class="flex items-start gap-2.5"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i> SLA garantisi &amp; özel hesap yöneticisi</li>
                        </ul>
                        <a href="#iletisim" class="mt-8 flex items-center justify-center gap-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--card2)]/70">Bize Ulaşın</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="sss" class="mx-auto max-w-3xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="text-center">
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-3.5 py-1.5 text-xs font-semibold text-[var(--accent-strong)]">Sıkça Sorulan Sorular</span>
                <h2 class="mt-4 text-3xl font-bold tracking-tight text-[var(--text)] sm:text-4xl">Merak edilenler</h2>
            </div>

            <div id="faq-list" class="mt-10 divide-y divide-[var(--border-subtle)] rounded-2xl border border-[var(--border-subtle)] bg-[var(--card)]">
                <div class="faq-item p-2" data-open="true">
                    <button type="button" class="faq-trigger flex w-full items-center justify-between gap-4 rounded-xl px-4 py-4 text-left hover:bg-[var(--card2)]">
                        <span class="text-sm font-semibold text-[var(--text)]">NV Agent herhangi bir web sitesine eklenebilir mi?</span>
                        <i data-lucide="chevron-down" class="faq-chevron h-4 w-4 shrink-0 text-[var(--muted)] transition-transform duration-200"></i>
                    </button>
                    <div class="faq-answer">
                        <div><p class="px-4 pb-4 text-sm leading-relaxed text-[var(--muted)]">Evet. Tek bir script etiketiyle, izole bir iframe içinde çalışan widget'ı istediğiniz siteye ekleyebilirsiniz. Her bot için tanımladığınız domain doğrulaması sayesinde widget yalnızca yetkili sitelerde çalışır.</p></div>
                    </div>
                </div>
                <div class="faq-item p-2" data-open="false">
                    <button type="button" class="faq-trigger flex w-full items-center justify-between gap-4 rounded-xl px-4 py-4 text-left hover:bg-[var(--card2)]">
                        <span class="text-sm font-semibold text-[var(--text)]">Teklifler nasıl oluşturuluyor, insan müdahalesi gerekiyor mu?</span>
                        <i data-lucide="chevron-down" class="faq-chevron h-4 w-4 shrink-0 text-[var(--muted)] transition-transform duration-200"></i>
                    </button>
                    <div class="faq-answer">
                        <div><p class="px-4 pb-4 text-sm leading-relaxed text-[var(--muted)]">Claude AI, ziyaretçinin verdiği yanıtları analiz ederek otomatik olarak kişiselleştirilmiş bir teklif metni oluşturur ve e-posta ile gönderir. Dilerseniz gönderim öncesi teklifleri panelden inceleyip düzenleyebilirsiniz.</p></div>
                    </div>
                </div>
                <div class="faq-item p-2" data-open="false">
                    <button type="button" class="faq-trigger flex w-full items-center justify-between gap-4 rounded-xl px-4 py-4 text-left hover:bg-[var(--card2)]">
                        <span class="text-sm font-semibold text-[var(--text)]">Soru akışını kendi işime göre özelleştirebilir miyim?</span>
                        <i data-lucide="chevron-down" class="faq-chevron h-4 w-4 shrink-0 text-[var(--muted)] transition-transform duration-200"></i>
                    </button>
                    <div class="faq-answer">
                        <div><p class="px-4 pb-4 text-sm leading-relaxed text-[var(--muted)]">Evet. Akış editörü ile her bot için kendi sorularınızı, sırasını ve dallanma senaryolarını sıfırdan tasarlayabilirsiniz.</p></div>
                    </div>
                </div>
                <div class="faq-item p-2" data-open="false">
                    <button type="button" class="faq-trigger flex w-full items-center justify-between gap-4 rounded-xl px-4 py-4 text-left hover:bg-[var(--card2)]">
                        <span class="text-sm font-semibold text-[var(--text)]">Birden fazla müşterim/markam için ayrı botlar oluşturabilir miyim?</span>
                        <i data-lucide="chevron-down" class="faq-chevron h-4 w-4 shrink-0 text-[var(--muted)] transition-transform duration-200"></i>
                    </button>
                    <div class="faq-answer">
                        <div><p class="px-4 pb-4 text-sm leading-relaxed text-[var(--muted)]">Evet, NV Agent çok kiracılı (multi-tenant) yapıdadır. Ajansanız için onlarca müşteri botunu tek panelden, birbirinden bağımsız olarak yönetebilirsiniz.</p></div>
                    </div>
                </div>
                <div class="faq-item p-2" data-open="false">
                    <button type="button" class="faq-trigger flex w-full items-center justify-between gap-4 rounded-xl px-4 py-4 text-left hover:bg-[var(--card2)]">
                        <span class="text-sm font-semibold text-[var(--text)]">Verilerim ve müşteri bilgilerim güvende mi?</span>
                        <i data-lucide="chevron-down" class="faq-chevron h-4 w-4 shrink-0 text-[var(--muted)] transition-transform duration-200"></i>
                    </button>
                    <div class="faq-answer">
                        <div><p class="px-4 pb-4 text-sm leading-relaxed text-[var(--muted)]">Widget izole bir iframe içinde çalışır ve tüm iletişim şifreli bağlantı üzerinden yapılır. Verileriniz yalnızca sizin panelinizde saklanır, başka bir müşteriyle paylaşılmaz.</p></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA banner -->
        <section id="iletisim" class="px-4 pb-20 sm:px-6 lg:px-8">
            <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-600 to-[#241a4d] px-8 py-14 text-center sm:px-16">
                <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-10 h-72 w-72 rounded-full bg-white/10"></div>
                <h2 class="relative text-3xl font-bold text-white sm:text-4xl">Teklif sürecinizi bugün otomatikleştirin</h2>
                <p class="relative mx-auto mt-3 max-w-xl text-sm leading-relaxed text-brand-100 sm:text-base">Bize ulaşın, ajansınıza veya işletmenize özel bir demo hazırlayalım ve NV Agent'un iş akışınıza nasıl entegre olduğunu birlikte görelim.</p>
                <div class="relative mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a href="mailto:merhaba@dreambot.app" class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-6 py-3.5 text-sm font-semibold text-brand-700 shadow-md transition hover:bg-brand-50">
                        <i data-lucide="mail" class="h-4 w-4"></i> merhaba@dreambot.app
                    </a>
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/40 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10">
                            Zaten hesabım var
                        </a>
                    @endif
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="border-t border-[var(--border-subtle)]">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid gap-10 lg:grid-cols-[2fr_1fr_1fr_1fr]">
                <div>
                    <a href="#top" class="flex items-center gap-2.5">
                        @if ($siteSettings->logo_url)
                            <img src="{{ $siteSettings->logo_url }}" alt="{{ $siteSettings->site_name ?? 'NV Agent' }}" class="h-9 w-auto max-w-[8rem] object-contain">
                        @else
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-500 text-white shadow-sm shadow-brand-500/30">
                                <i data-lucide="message-circle" class="h-5 w-5"></i>
                            </div>
                        @endif
                        <span class="text-base font-bold text-[var(--text)]">{{ $siteSettings->site_name ?? 'NV Agent' }}</span>
                    </a>
                    <p class="mt-4 max-w-xs text-sm leading-relaxed text-[var(--muted)]">Ajanslar için müşteri sitelerine gömülen, Claude AI ile otomatik teklif üreten çok kiracılı chatbot platformu.</p>
                    <div class="mt-5 flex items-center gap-2.5">
                        <a href="#" title="X (Twitter)" class="flex h-9 w-9 items-center justify-center rounded-lg border border-[var(--border-subtle)] text-[var(--muted)] transition hover:border-brand-500/40 hover:text-[var(--text)]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></a>
                        <a href="#" title="Instagram" class="flex h-9 w-9 items-center justify-center rounded-lg border border-[var(--border-subtle)] text-[var(--muted)] transition hover:border-brand-500/40 hover:text-[var(--text)]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.012-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg></a>
                        <a href="#" title="LinkedIn" class="flex h-9 w-9 items-center justify-center rounded-lg border border-[var(--border-subtle)] text-[var(--muted)] transition hover:border-brand-500/40 hover:text-[var(--text)]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg></a>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Ürün</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-[var(--muted)]">
                        <li><a href="#ozellikler" class="hover:text-[var(--text)]">Özellikler</a></li>
                        <li><a href="#nasil-calisir" class="hover:text-[var(--text)]">Nasıl Çalışır</a></li>
                        <li><a href="#fiyatlandirma" class="hover:text-[var(--text)]">Fiyatlandırma</a></li>
                        <li><a href="#sss" class="hover:text-[var(--text)]">SSS</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Şirket</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-[var(--muted)]">
                        <li><a href="#" class="hover:text-[var(--text)]">Hakkımızda</a></li>
                        <li><a href="#" class="hover:text-[var(--text)]">Blog</a></li>
                        <li><a href="#iletisim" class="hover:text-[var(--text)]">İletişim</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Yasal</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-[var(--muted)]">
                        <li><a href="#" class="hover:text-[var(--text)]">Kullanım Şartları</a></li>
                        <li><a href="#" class="hover:text-[var(--text)]">Gizlilik Politikası</a></li>
                        <li><a href="#" class="hover:text-[var(--text)]">KVKK</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 flex flex-col items-center justify-between gap-3 border-t border-[var(--border-subtle)] pt-6 sm:flex-row">
                <p class="text-xs text-[var(--muted)]">© {{ date('Y') }} {{ $siteSettings->site_name ?? 'NV Agent' }}. Tüm hakları saklıdır.</p>
                <div class="flex items-center gap-4 text-xs text-[var(--muted)]">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="hover:text-[var(--text)]">Giriş Yap</a>
                    @endif
                    @if (Route::has('register'))
                        <span aria-hidden="true">•</span>
                        <a href="{{ route('register') }}" class="hover:text-[var(--text)]">Kayıt Ol</a>
                    @endif
                </div>
            </div>
        </div>
    </footer>

    <!-- Scroll to top -->
    <button id="scroll-top-btn" type="button" aria-label="Sayfanın başına dön"
        class="fixed bottom-6 right-6 z-50 flex h-11 w-11 translate-y-3 items-center justify-center rounded-full bg-brand-500 text-white opacity-0 shadow-lg shadow-brand-500/30 pointer-events-none transition hover:bg-brand-600">
        <i data-lucide="arrow-up" class="h-5 w-5"></i>
    </button>

    <script>
        lucide.createIcons();

        // Scroll to top button — appears after scrolling past the hero
        const scrollTopBtn = document.getElementById('scroll-top-btn');
        function toggleScrollTopBtn() {
            const visible = window.scrollY > 480;
            scrollTopBtn.classList.toggle('opacity-0', !visible);
            scrollTopBtn.classList.toggle('opacity-100', visible);
            scrollTopBtn.classList.toggle('translate-y-3', !visible);
            scrollTopBtn.classList.toggle('translate-y-0', visible);
            scrollTopBtn.classList.toggle('pointer-events-none', !visible);
        }
        window.addEventListener('scroll', toggleScrollTopBtn, { passive: true });
        toggleScrollTopBtn();
        scrollTopBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

        // Mobile nav toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        mobileMenuBtn.addEventListener('click', () => {
            const isHidden = mobileMenu.classList.contains('hidden');
            mobileMenu.classList.toggle('hidden', !isHidden);
            mobileMenuBtn.innerHTML = isHidden ? '<i data-lucide="x" class="h-6 w-6"></i>' : '<i data-lucide="menu" class="h-6 w-6"></i>';
            lucide.createIcons();
        });
        mobileMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                mobileMenu.classList.add('hidden');
                mobileMenuBtn.innerHTML = '<i data-lucide="menu" class="h-6 w-6"></i>';
                lucide.createIcons();
            });
        });

        // FAQ accordion — single item open at a time
        const faqItems = Array.from(document.querySelectorAll('.faq-item'));
        faqItems.forEach((item) => {
            item.querySelector('.faq-trigger').addEventListener('click', () => {
                const willOpen = item.dataset.open !== 'true';
                faqItems.forEach((other) => { other.dataset.open = 'false'; });
                item.dataset.open = willOpen ? 'true' : 'false';
            });
        });
    </script>

    {{-- NV Agent kendi widget'ını kendi landing page'inde test/demo amaçlı gösteriyor. --}}
    <script src="{{ rtrim(config('services.widget.url'), '/') }}/embed.js" data-bot-key="GLppXMTs8ZSqtyVJyZDX8cv9mIKaH4Nc"></script>
</body>
</html>
