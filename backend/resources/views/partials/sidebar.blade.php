{{--
  Sidebar menüsü — role göre (superadmin / user) değişir.
  Item şekli: ['label', 'route', 'icon' (lucide adı)]
--}}
@php
    $user = Auth::user();
    $ownBot = $user->isSuperadmin() ? null : $user->client->bots()->first();

    $menuGroups = $user->isSuperadmin()
        ? [
            [
                'title' => 'Genel',
                'items' => [
                    ['label' => 'Panel', 'route' => 'superadmin.dashboard', 'icon' => 'layout-dashboard'],
                    ['label' => 'Hesaplar', 'route' => 'superadmin.accounts.index', 'icon' => 'users'],
                    ['label' => 'Kullanıcılar', 'route' => 'superadmin.users.index', 'icon' => 'user-round'],
                    ['label' => 'Planlar', 'route' => 'superadmin.plans.index', 'icon' => 'credit-card'],
                    ['label' => 'Site Ayarları', 'route' => 'superadmin.settings.edit', 'icon' => 'settings'],
                    ['label' => 'Entegrasyonlar', 'route' => 'superadmin.integrations.edit', 'icon' => 'plug'],
                    ['label' => 'Çeviriler', 'route' => 'superadmin.translations.index', 'icon' => 'languages'],
                    ['label' => 'Hata Logları', 'route' => 'superadmin.error-logs.index', 'icon' => 'file-warning'],
                ],
            ],
        ]
        : [
            [
                'title' => 'Genel',
                'items' => array_filter([
                    ['label' => 'Panel', 'route' => 'panel.dashboard', 'icon' => 'layout-dashboard'],
                    $ownBot ? ['label' => 'Bot Ayarları', 'route' => 'bots.edit', 'params' => [$ownBot], 'icon' => 'bot'] : null,
                    $ownBot ? ['label' => 'Soru Akışı', 'route' => 'bots.flow.edit', 'params' => [$ownBot], 'icon' => 'workflow'] : null,
                    $ownBot ? ['label' => 'Teklif Mektubu', 'route' => 'bots.offer-template.edit', 'params' => [$ownBot], 'icon' => 'mail'] : null,
                    $ownBot && $user->client->hasFeature('widget_text_customize') ? ['label' => 'Chat Metinleri', 'route' => 'bots.widget-texts.edit', 'params' => [$ownBot], 'icon' => 'message-square-text'] : null,
                    Route::has('panel.packages.index') && $user->client->hasFeature('custom_packages') ? ['label' => 'Paketler', 'route' => 'panel.packages.index', 'icon' => 'package'] : null,
                    ['label' => 'İşletme Profili', 'route' => 'panel.profile.edit', 'icon' => 'building-2'],
                    Route::has('panel.subscription.show') ? ['label' => 'Abonelik', 'route' => 'panel.subscription.show', 'icon' => 'credit-card'] : null,
                    Route::has('panel.sessions.index') ? ['label' => 'Oturumlar', 'route' => 'panel.sessions.index', 'activePattern' => 'panel.sessions.*', 'icon' => 'history'] : null,
                    $user->client->hasFeature('reports_access') ? ['label' => 'Raporlar', 'route' => 'panel.reports.index', 'icon' => 'bar-chart-3'] : null,
                ]),
            ],
        ];
@endphp

<nav class="flex-1 overflow-y-auto px-4 py-6 space-y-6">
    @foreach ($menuGroups as $group)
        <div>
            <p class="sidebar-label px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ $group['title'] }}</p>
            <ul class="space-y-1">
                @foreach ($group['items'] as $item)
                    @php
                        $isActive = request()->routeIs($item['route']) || (!empty($item['activePattern']) && request()->routeIs($item['activePattern']));
                        $url = route($item['route'], $item['params'] ?? []);
                    @endphp
                    <li>
                        <a href="{{ $url }}" title="{{ $item['label'] }}" class="nav-link{{ $isActive ? ' active' : '' }} flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium">
                            <i data-lucide="{{ $item['icon'] }}" class="h-[18px] w-[18px] shrink-0"></i>
                            <span class="sidebar-label">{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
