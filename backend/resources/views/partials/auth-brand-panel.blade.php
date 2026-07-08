{{--
  Auth sayfalarının (login/register) sol tarafındaki marka paneli.
  Beklenen değişkenler: $heading (string), $subtitle (string),
  $features (array of ['icon' => lucide-adı, 'text' => string])
--}}
<div class="relative hidden w-1/2 overflow-hidden bg-gradient-to-br from-brand-700 via-brand-500 to-[#fc5c7d] lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
    <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-white/10"></div>
    <div class="pointer-events-none absolute -bottom-32 -left-16 h-80 w-80 rounded-full bg-white/10"></div>

    @php($siteSettings = \App\Models\SiteSetting::current())

    <a href="/" class="relative flex items-center gap-3">
        @if ($siteSettings->logo_url)
            <img src="{{ $siteSettings->logo_url }}" alt="{{ $siteSettings->site_name ?? config('app.name') }}" class="h-10 w-auto max-w-[8rem] shrink-0 object-contain">
        @else
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-white backdrop-blur">
                <i data-lucide="message-circle" class="h-5 w-5"></i>
            </div>
        @endif
        <div class="leading-tight">
            <p class="text-sm font-bold text-white">{{ $siteSettings->site_name ?? config('app.name') }}</p>
            <p class="text-xs text-brand-100">AI destekli teklif chatbot'u</p>
        </div>
    </a>

    <div class="relative max-w-md">
        <h1 class="text-3xl font-bold leading-tight text-white xl:text-4xl">{{ $heading }}</h1>
        <p class="mt-4 text-sm leading-relaxed text-brand-100">{{ $subtitle }}</p>

        <ul class="mt-8 space-y-3 text-sm text-white">
            @foreach ($features as $feature)
                <li class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15"><i data-lucide="{{ $feature['icon'] }}" class="h-4 w-4"></i></span>
                    {{ $feature['text'] }}
                </li>
            @endforeach
        </ul>
    </div>

    <p class="relative text-xs text-brand-100">&copy; {{ date('Y') }} {{ $siteSettings->site_name ?? config('app.name') }}</p>
</div>
