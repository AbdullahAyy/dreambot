<x-app-layout>
    <x-slot name="header">
        <h2 class="text-lg font-semibold text-[var(--text)]">{{ $bot->name }}</h2>
        <p class="text-xs text-[var(--muted)]">Chat Metinleri</p>
    </x-slot>

    @php
        $initialStrings = $translations->mapWithKeys(fn ($t) => [
            $t->key => old("strings.{$t->key}", $bot->widget_strings[$t->key] ?? ''),
        ]);
        $defaults = $translations->mapWithKeys(fn ($t) => [$t->key => $t->tr]);
    @endphp

    <div class="space-y-6"
        x-data="{
            strings: {{ Illuminate\Support\Js::from($initialStrings) }},
            defaults: {{ Illuminate\Support\Js::from($defaults) }},
            text(key) { return this.strings[key] || this.defaults[key] || ''; },
            previewScreen: 'question',
        }">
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

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                    <div class="space-y-4">
                        @foreach ($translations as $translation)
                            <div class="rounded-xl border border-[var(--border-subtle)] p-4">
                                <p class="text-sm font-medium text-[var(--text)]">{{ $translation->description ?? $translation->key }}</p>
                                <p class="mt-0.5 font-mono text-xs text-[var(--muted)]">{{ $translation->key }}</p>
                                <div class="mt-3">
                                    <textarea name="strings[{{ $translation->key }}]" rows="2"
                                        x-model="strings['{{ $translation->key }}']"
                                        placeholder="{{ $translation->tr }}"
                                        class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--page)] px-3 py-2 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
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

                {{-- Sağdaki önizleme sayfa kaydırılsa da yerinde kalsın diye sticky —
                     kullanıcı alttaki metinleri düzenlerken bot'unun nasıl göründüğünü
                     hep görebilsin. --}}
                <section class="flex h-[calc(100vh-7rem)] flex-col rounded-2xl bg-[var(--card)] p-6 shadow-sm shadow-black/10 lg:sticky lg:top-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-[var(--text)]">Önizleme</h2>
                        <div class="flex gap-1 rounded-lg bg-[var(--page)] p-1 text-xs">
                            <button type="button" @click="previewScreen = 'question'"
                                :class="previewScreen === 'question' ? 'bg-[var(--card)] text-[var(--text)] shadow-sm' : 'text-[var(--muted)]'"
                                class="rounded-md px-2.5 py-1 font-medium transition">Soru</button>
                            <button type="button" @click="previewScreen = 'thanks'"
                                :class="previewScreen === 'thanks' ? 'bg-[var(--card)] text-[var(--text)] shadow-sm' : 'text-[var(--muted)]'"
                                class="rounded-md px-2.5 py-1 font-medium transition">Teşekkür</button>
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-[var(--muted)]">Ziyaretçinin bot'unuzda gerçekte göreceği metinler.</p>

                    <div class="mt-4 flex flex-1 items-center justify-center overflow-hidden rounded-xl bg-[var(--page)] p-6">
                        <div class="flex h-full max-h-[520px] w-full max-w-[300px] flex-col overflow-hidden rounded-3xl bg-[#14151f] shadow-[0_24px_60px_-12px_rgba(0,0,0,0.5)]">
                            {{-- Header --}}
                            <div class="relative flex items-center gap-2.5 overflow-hidden px-4 py-3.5" style="background: linear-gradient(135deg, {{ $bot->theme_color ?? '#7c5cfc' }}, {{ $bot->theme_color ?? '#7c5cfc' }});">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white/20 ring-2 ring-white/40">
                                    @if ($bot->mascot_image_url)
                                        <img src="{{ $bot->mascot_image_url }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        <i data-lucide="message-circle" class="h-4 w-4 text-white"></i>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-semibold text-white">{{ $bot->name }}</p>
                                    <p class="flex items-center gap-1 truncate text-[10px] text-white/75">
                                        <span class="h-1 w-1 shrink-0 rounded-full bg-emerald-300"></span>
                                        <span x-text="text('usually_replies')"></span>
                                    </p>
                                </div>
                            </div>

                            {{-- Body --}}
                            <template x-if="previewScreen === 'question'">
                                <div class="flex flex-1 flex-col gap-3 bg-gradient-to-b from-[#14151f] to-[#0f1018] p-4">
                                    <div>
                                        <div class="mb-1.5 flex items-center justify-between">
                                            <p class="text-[10px] font-medium text-slate-400" x-text="text('question_progress').replace('{current}', '1').replace('{total}', '5')"></p>
                                            <p class="text-[10px] font-semibold" :style="{ color: '{{ $bot->theme_color ?? '#7c5cfc' }}' }">%20</p>
                                        </div>
                                        <div class="h-1 w-full overflow-hidden rounded-full bg-white/8">
                                            <div class="h-full w-1/5 rounded-full" :style="{ backgroundColor: '{{ $bot->theme_color ?? '#7c5cfc' }}' }"></div>
                                        </div>
                                    </div>

                                    <div class="rounded-2xl rounded-tl-sm border border-white/8 bg-white/5 p-3">
                                        <p class="text-xs font-medium leading-relaxed text-slate-100">Bütçeniz nedir?</p>
                                    </div>

                                    <textarea rows="2" disabled :placeholder="text('answer_placeholder')"
                                        class="w-full resize-none rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs text-slate-100 placeholder:text-slate-500"></textarea>

                                    <div class="mt-auto flex gap-2">
                                        <button type="button" disabled class="rounded-xl border border-white/10 px-3 py-2 text-[11px] font-semibold text-slate-300" x-text="text('back')"></button>
                                        <button type="button" disabled class="flex-1 rounded-xl px-3 py-2 text-[11px] font-semibold text-white" :style="{ backgroundColor: '{{ $bot->theme_color ?? '#7c5cfc' }}' }" x-text="text('send')"></button>
                                    </div>
                                </div>
                            </template>

                            <template x-if="previewScreen === 'thanks'">
                                <div class="flex flex-1 flex-col items-center justify-center gap-3 bg-gradient-to-b from-[#14151f] to-[#0f1018] px-5 text-center">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full text-white" :style="{ backgroundColor: '{{ $bot->theme_color ?? '#7c5cfc' }}' }">
                                        <i data-lucide="check" class="h-6 w-6"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-100" x-text="text('thanks_title')"></p>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-400" x-text="text('thanks_body')"></p>
                                    </div>
                                </div>
                            </template>

                            <div class="shrink-0 border-t border-white/8 bg-[#14151f] py-1.5 text-center text-[9px] tracking-wide text-slate-500">
                                Powered by <span class="font-semibold text-slate-400">{{ config('product.name') }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </form>
    </div>
</x-app-layout>
