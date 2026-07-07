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
                <button class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card2)] px-4 py-2.5 text-xs font-semibold uppercase tracking-wide text-[var(--text)] transition hover:bg-[var(--overlay-soft)]">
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
                                        {{ ['single_choice' => 'Tekli Seçim', 'multi_choice' => 'Çoklu Seçim', 'text' => 'Serbest Metin', 'email' => 'E-posta'][$question->type] }}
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
