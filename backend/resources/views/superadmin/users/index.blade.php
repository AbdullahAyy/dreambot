<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-semibold text-[var(--text)]">Kullanıcılar</h2>
                <p class="text-xs text-[var(--muted)]">Platforma üye olan tüm kullanıcılar</p>
            </div>
            <a href="{{ route('superadmin.users.create') }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                <i data-lucide="plus" class="h-4 w-4"></i> Yeni Süperadmin
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-400">
                {{ $errors->first() }}
            </div>
        @endif
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <form method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--muted)]"></i>
                    <input type="text" name="q" value="{{ $search }}" placeholder="İsim veya e-posta ara…"
                        class="w-full rounded-xl border-[var(--border-subtle)] bg-[var(--page)] pl-9 text-sm text-[var(--text)] focus:border-brand-500 focus:ring-brand-500">
                </div>
                <select name="role" onchange="this.form.submit()"
                    class="rounded-xl border-[var(--border-subtle)] bg-[var(--page)] text-sm text-[var(--text)] focus:border-brand-500 focus:ring-brand-500">
                    <option value="" @selected(! $role)>Tüm roller</option>
                    <option value="user" @selected($role === 'user')>Kullanıcı</option>
                    <option value="superadmin" @selected($role === 'superadmin')>Süperadmin</option>
                </select>
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-600">
                    <i data-lucide="search" class="h-4 w-4"></i> Ara
                </button>
                @if ($search !== '' || $role)
                    <a href="{{ route('superadmin.users.index') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-medium text-[var(--muted)] transition hover:bg-[var(--page)] hover:text-[var(--text)]">
                        Temizle
                    </a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--border-subtle)] text-xs uppercase tracking-wider text-[var(--muted)]">
                            <th class="px-4 py-3 font-semibold">Kullanıcı</th>
                            <th class="px-4 py-3 font-semibold">Hesap</th>
                            <th class="px-4 py-3 font-semibold">Rol</th>
                            <th class="px-4 py-3 font-semibold">Plan</th>
                            <th class="px-4 py-3 font-semibold">Doğrulama</th>
                            <th class="px-4 py-3 font-semibold">Bot / Oturum</th>
                            <th class="px-4 py-3 font-semibold">Kayıt Tarihi</th>
                            <th class="px-4 py-3 text-right font-semibold">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border-subtle)]">
                        @forelse ($users as $user)
                            <tr class="hover:bg-[var(--page)]">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$user" size="sm" />
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-[var(--text)]">{{ $user->name }}</p>
                                            <p class="truncate text-xs text-[var(--muted)]">{{ $user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-[var(--text)]">{{ $user->client?->company_name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $user->role === 'superadmin' ? 'bg-brand-500/15 text-[var(--accent-strong)]' : 'bg-[var(--card2)] text-[var(--text)]' }}">
                                        {{ $user->role === 'superadmin' ? 'Süperadmin' : 'Kullanıcı' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @php $subscription = $user->client?->subscription @endphp
                                    @if (! $subscription)
                                        <span class="text-xs text-[var(--muted)]">—</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $subscription->status_class }}">
                                            {{ $subscription->pricingPlan?->name ?? $subscription->plan_label }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($user->email_verified_at)
                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-400">
                                            <i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i> Doğrulandı
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-amber-400">
                                            <i data-lucide="alert-circle" class="h-3.5 w-3.5"></i> Doğrulanmadı
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[var(--text)]">
                                    {{ $user->client?->bots_count ?? 0 }} / {{ $user->client?->sessions_count ?? 0 }}
                                </td>
                                <td class="px-4 py-3 text-[var(--muted)]">{{ $user->created_at->format('d.m.Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($user->role === 'superadmin' && $user->id !== auth()->id())
                                        <form action="{{ route('superadmin.users.destroy', $user) }}" method="POST"
                                            onsubmit="return confirm('{{ $user->name }} adlı süperadmin hesabı silinsin mi? Bu işlem geri alınamaz.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Süperadmini Sil"
                                                class="rounded-lg p-2 text-[var(--muted)] transition hover:bg-rose-500/10 hover:text-rose-500">
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-sm text-[var(--muted)]">Sonuç bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="mt-4 border-t border-[var(--border-subtle)] pt-4">
                    {{ $users->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
