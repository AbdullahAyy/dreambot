@php
    $hasEmailQuestion = $flow->questions->contains('type', 'email');
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-semibold text-[var(--text)]">{{ $bot->name }}</h2>
                <p class="text-xs text-[var(--muted)]">Soru Akışı — v{{ $flow->version }}</p>
            </div>
            <form action="{{ route('bots.flow.publish', $bot) }}" method="POST"
                onsubmit="return confirm('Yeni versiyon yayınlanacak. Devam eden/tamamlanmış oturumlar mevcut versiyonda kalacak, yeni ziyaretçiler yeni versiyonu görecek. Devam edilsin mi?');">
                @csrf
                <button type="submit" @disabled(! $hasEmailQuestion)
                    title="{{ $hasEmailQuestion ? '' : 'Yayınlamadan önce e-posta tipinde bir soru eklemelisiniz' }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-xs font-semibold uppercase tracking-wide text-[var(--text)] transition hover:bg-[var(--overlay-soft)] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-[var(--card2)]">
                    <i data-lucide="rocket" class="h-3.5 w-3.5"></i> Yeni Versiyon Yayınla
                </button>
            </form>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-brand-500/30 bg-brand-500/10 p-4 text-sm text-[var(--accent-strong)]">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-400">
                {{ session('error') }}
            </div>
        @endif

        @unless ($hasEmailQuestion)
            <div class="flex items-start gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-400">
                <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <p>Soru akışınızda e-posta tipinde bir soru bulunmuyor. Teklif e-postası ancak ziyaretçi e-posta adresini paylaşırsa gönderilebilir — eklemeden bu akışı yayınlayamaz veya botu aktif edemezsiniz.</p>
            </div>
        @endunless

        @if ($flow->questions->isNotEmpty())
            <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Akış Önizlemesi</h2>
                <p class="mt-1 text-sm text-[var(--muted)]">Ziyaretçi bir soruyu cevapladığında akışın nereye devam ettiğini gösterir.</p>

                <div class="mt-4 space-y-2.5">
                    @foreach ($flow->questions as $question)
                        @php
                            $defaultNext = $flow->questions->where('order', '>', $question->order)->sortBy('order')->first();
                        @endphp
                        <div class="rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] p-4">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-500/15 text-xs font-bold text-[var(--accent-strong)]">{{ $question->order }}</span>
                                <p class="min-w-0 flex-1 truncate text-sm font-medium text-[var(--text)]">{{ $question->question_text }}</p>
                                <span class="shrink-0 rounded-full bg-[var(--card2)] px-2 py-0.5 text-[11px] font-medium text-[var(--muted)]">
                                    {{ ['single_choice' => 'Tekli Seçim', 'multi_choice' => 'Çoklu Seçim', 'text' => 'Serbest Metin', 'email' => 'E-posta', 'file' => 'Dosya Yükleme'][$question->type] }}
                                </span>
                            </div>

                            <div class="mt-2.5 ml-[34px] space-y-1.5">
                                @if ($question->options)
                                    @foreach ($question->options as $option)
                                        @php
                                            $targetId = $question->next_logic[$option] ?? null;
                                            $target = $targetId ? $flow->questions->firstWhere('id', $targetId) : null;
                                        @endphp
                                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                            <span class="rounded-md bg-[var(--card2)] px-1.5 py-0.5 text-[var(--muted)]">{{ Str::limit($option, 24) }}</span>
                                            <i data-lucide="arrow-right" class="h-3 w-3 text-[var(--muted)]"></i>
                                            @if ($targetId && $target)
                                                <span class="rounded-full bg-brand-500/10 px-2 py-0.5 font-medium text-[var(--accent-strong)]">#{{ $target->order }} — {{ Str::limit($target->question_text, 30) }}</span>
                                            @elseif ($targetId && ! $target)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-500/10 px-2 py-0.5 font-medium text-rose-400">
                                                    <i data-lucide="alert-triangle" class="h-3 w-3"></i> kırık bağlantı
                                                </span>
                                            @elseif ($defaultNext)
                                                <span class="text-[var(--muted)]">sıradaki soru (#{{ $defaultNext->order }})</span>
                                            @else
                                                <span class="text-[var(--muted)]">akış burada sona erer</span>
                                            @endif
                                        </div>
                                    @endforeach
                                @else
                                    <div class="flex items-center gap-1.5 text-xs text-[var(--muted)]">
                                        @if ($defaultNext)
                                            <i data-lucide="arrow-down" class="h-3 w-3"></i> sıradaki soru (#{{ $defaultNext->order }})
                                        @else
                                            <i data-lucide="flag" class="h-3 w-3"></i> akış burada sona erer
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Sorular</h2>

            @if ($flow->questions->isEmpty())
                <p class="mt-4 text-sm text-[var(--muted)]">Henüz soru eklenmedi. Aşağıdaki formdan ilk soruyu ekleyin.</p>
            @endif

            <ul id="question-list" data-reorder-url="{{ route('flows.questions.reorder', $flow) }}" class="mt-4 space-y-2">
                @foreach ($flow->questions as $question)
                    <li data-id="{{ $question->id }}" x-data="{ editing: false }" class="rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] p-4">
                        <div x-show="!editing" class="flex items-start justify-between">
                            <div class="flex items-start gap-3 cursor-move">
                                <i data-lucide="grip-vertical" class="mt-0.5 h-4 w-4 shrink-0 text-[var(--text)]"></i>
                                <div>
                                    <span class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">
                                        {{ ['single_choice' => 'Tekli Seçim', 'multi_choice' => 'Çoklu Seçim', 'text' => 'Serbest Metin', 'email' => 'E-posta', 'file' => 'Dosya Yükleme'][$question->type] }}
                                    </span>
                                    <p class="text-sm text-[var(--text)]">{{ $question->question_text }}</p>
                                    @if ($question->options)
                                        <p class="mt-1 text-xs text-[var(--muted)]">Seçenekler: {{ implode(', ', $question->options) }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-1 ms-4">
                                <button type="button" @click="editing = true" title="Düzenle" class="rounded-lg p-2 text-[var(--muted)] transition hover:bg-[var(--card)] hover:text-brand-600">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </button>
                                <form action="{{ route('questions.destroy', $question) }}" method="POST" onsubmit="return confirm('Bu soru silinsin mi?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Sil" class="rounded-lg p-2 text-[var(--muted)] transition hover:bg-rose-500/10 hover:text-rose-500">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div x-show="editing" x-cloak class="mt-1">
                            @include('bots.flow._question-form', ['flow' => $flow, 'question' => $question, 'action' => route('questions.update', $question), 'method' => 'PATCH'])
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Yeni Soru Ekle</h2>
            <div class="mt-4">
                @include('bots.flow._question-form', ['flow' => $flow, 'question' => null, 'action' => route('flows.questions.store', $flow), 'method' => 'POST'])
            </div>
        </section>
    </div>

    @once
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const list = document.getElementById('question-list');
                    if (!list || typeof Sortable === 'undefined') return;

                    new Sortable(list, {
                        animation: 150,
                        handle: '.cursor-move',
                        onEnd: function () {
                            const orderedIds = [...list.querySelectorAll('li[data-id]')].map((li) => li.dataset.id);
                            fetch(list.dataset.reorderUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                                body: JSON.stringify({ ordered_ids: orderedIds }),
                            });
                        },
                    });
                });
            </script>
        @endpush
    @endonce
</x-app-layout>
