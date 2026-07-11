<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php($siteSettings = \App\Models\SiteSetting::current())

        <title>{{ $siteSettings->displayTitle() }}</title>
        @if ($siteSettings->favicon_url)
            <link rel="icon" href="{{ $siteSettings->favicon_url }}">
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=nunito:300,400,500,600,700|syne:600,700,800&display=swap" rel="stylesheet" />

        <script>
            // Login/register ekranları panel içindeki manuel tema tercihinden
            // (localStorage 'theme') kasıtlı olarak BAĞIMSIZ — burada sadece
            // ziyaretçinin sistem/tarayıcı tercihine (prefers-color-scheme)
            // otomatik uyum sağlanır, oturum açmamış bir ziyaretçinin panelde
            // seçtiği bir tercih zaten yoktur.
            (function () {
                if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[var(--page)] text-[var(--text)] antialiased">
        {{ $slot }}

        <script>lucide.createIcons();</script>
        @stack('scripts')
    </body>
</html>
