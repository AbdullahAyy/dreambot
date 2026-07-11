<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">{{ $bot->name }}</h2>
        <p class="text-xs text-[var(--muted)]">Chat Metinleri</p>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        <section class="rounded-2xl border border-brand-500/20 bg-brand-500/10 p-5">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--card)] text-brand-500">
                    <i data-lucide="message-square-text" class="h-[18px] w-[18px]"></i>
                </span>
                <p class="text-sm leading-relaxed text-[var(--text)]">
                    Chat bubble'daki her metni bu bot için tek tek özelleştirebilirsiniz.
                    Boş bıraktığınız bir alan, platform genelindeki varsayılan metni (aşağıda soluk olarak gösterilir) kullanmaya devam eder.
                </p>
            </div>
        </section>

        <form method="POST" action="{{ route('bots.widget-texts.update', $bot) }}">
            @csrf
            @method('PUT')

            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <div class="space-y-4">
                    @foreach ($translations as $translation)
                        <div class="rounded-xl border border-[var(--border-subtle)] p-4">
                            <p class="text-sm font-medium text-[var(--text)]">{{ $translation->description ?? $translation->key }}</p>
                            <p class="mt-0.5 font-mono text-xs text-[var(--muted)]">{{ $translation->key }}</p>
                            <div class="mt-3">
                                <textarea name="strings[{{ $translation->key }}]" rows="2"
                                    placeholder="{{ $translation->tr }}"
                                    class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old("strings.{$translation->key}", $bot->widget_strings[$translation->key] ?? '') }}</textarea>
                                <x-input-error :messages="$errors->get('strings.'.$translation->key)" class="mt-1.5" />
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 flex items-center justify-between">
                    <p class="text-xs text-[var(--muted)]">Değişiklikleriniz kaydedilene kadar uygulanmaz.</p>
                    <x-primary-button>
                        <i data-lucide="save" class="h-4 w-4"></i> Kaydet
                    </x-primary-button>
                </div>
            </section>
        </form>
    </div>
</x-app-layout>
