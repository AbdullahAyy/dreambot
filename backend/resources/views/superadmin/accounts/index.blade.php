<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">Hesaplar</h2>
        <p class="text-xs text-[var(--muted)]">Platformdaki tüm hesaplar — bot durumunu buradan aç/kapat yapabilirsiniz</p>
    </x-slot>

    <div class="space-y-6">
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--border-subtle)] text-xs uppercase tracking-wider text-[var(--muted)]">
                            <th class="px-4 py-3 font-semibold">Şirket</th>
                            <th class="px-4 py-3 font-semibold">Yetkili</th>
                            <th class="px-4 py-3 font-semibold">Sektör</th>
                            <th class="px-4 py-3 font-semibold">Bot Sayısı</th>
                            <th class="px-4 py-3 font-semibold">Toplam Oturum</th>
                            <th class="px-4 py-3 font-semibold">Bot Durumu</th>
                            <th class="px-4 py-3 text-right font-semibold">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border-subtle)]">
                        @forelse ($clients as $client)
                            <tr class="hover:bg-[var(--page)]">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-500/15 text-xs font-bold text-[var(--accent-strong)]">
                                            {{ strtoupper(substr($client->company_name, 0, 2)) }}
                                        </div>
                                        <p class="font-medium text-[var(--text)]">{{ $client->company_name }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-[var(--text)]">{{ $client->users->first()?->email ?? '—' }}</td>
                                <td class="px-4 py-3 text-[var(--muted)]">{{ $client->sector ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[var(--card2)] px-2.5 py-1 text-xs font-medium text-[var(--text)]">
                                        {{ $client->bots_count }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-[var(--text)]">{{ $client->sessions_count }}</td>
                                <td class="px-4 py-3">
                                    @if ($bot = $client->bots->first())
                                        <div
                                            class="flex items-center gap-2"
                                            x-data="{
                                                active: {{ $bot->is_active ? 'true' : 'false' }},
                                                loading: false,
                                                toggle() {
                                                    if (this.loading) return;
                                                    this.loading = true;
                                                    fetch('{{ route('bots.toggle-active', $bot) }}', {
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
                                            <span class="text-xs font-medium" :class="active ? 'text-emerald-400' : 'text-[var(--muted)]'" x-text="active ? 'Aktif' : 'Pasif'"></span>
                                        </div>
                                    @else
                                        <span class="text-xs text-[var(--muted)]">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ($bot)
                                        <a href="{{ route('bots.edit', $bot) }}" title="Bot Ayarları"
                                            class="rounded-lg p-2 text-[var(--muted)] transition hover:bg-[var(--card2)] hover:text-[var(--accent-strong)]">
                                            <i data-lucide="bot" class="h-4 w-4"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-sm text-[var(--muted)]">Henüz hesap yok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($clients->hasPages())
                <div class="mt-4 border-t border-[var(--border-subtle)] pt-4">
                    {{ $clients->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
