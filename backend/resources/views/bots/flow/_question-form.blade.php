@php
    $options = old('options', $question->options ?? []);
    $nextLogic = old('next_logic', $question->next_logic ?? []);
    $initialOptions = collect($options)->map(fn ($opt) => ['text' => $opt, 'next' => (string) ($nextLogic[$opt] ?? '')])->values();
@endphp
<form method="POST" action="{{ $action }}" class="space-y-3" x-data="{
        type: '{{ old('type', $question->type ?? 'single_choice') }}',
        questionText: {{ Illuminate\Support\Js::from(old('question_text', $question->question_text ?? '')) }},
        options: {{ Illuminate\Support\Js::from($initialOptions->count() ? $initialOptions : [['text' => '', 'next' => '']]) }},
        suggesting: false,
        suggestError: '',
        suggest(hint) {
            this.suggesting = true;
            this.suggestError = '';
            fetch('{{ route('flows.questions.suggest', $flow) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({ hint }),
            })
                .then(async (res) => {
                    const data = await res.json();
                    if (! res.ok) throw new Error(data.message || 'Öneri alınamadı.');
                    return data;
                })
                .then((data) => {
                    this.questionText = data.question_text;
                    this.type = data.type;
                    this.options = (data.options && data.options.length ? data.options : [''])
                        .map((text) => ({ text, next: '' }));
                })
                .catch((e) => { this.suggestError = e.message; })
                .finally(() => { this.suggesting = false; });
        },
    }">
    @csrf
    @if ($method === 'PATCH')
        @method('PATCH')
    @endif

    <div x-data="{ hint: '' }" class="rounded-lg border border-dashed border-brand-500/30 bg-brand-500/5 p-3">
        <div class="flex gap-2">
            <input type="text" x-model="hint" placeholder="İsteğe bağlı ipucu (ör. bütçe, hizmet türü)…"
                class="block flex-1 rounded-lg border border-[var(--border-subtle)] bg-[var(--card)] px-3 py-2 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
            <button type="button" :disabled="suggesting" @click="suggest(hint)"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-brand-500/30 bg-brand-500/10 px-3 py-2 text-sm font-medium text-[var(--accent-strong)] transition hover:bg-brand-500/20 disabled:cursor-not-allowed disabled:opacity-50">
                <i data-lucide="sparkles" class="h-4 w-4"></i>
                <span x-text="suggesting ? 'Öneriliyor…' : 'AI\'dan öneri al'"></span>
            </button>
        </div>
        <p x-show="suggestError" x-cloak x-text="suggestError" class="mt-1.5 text-xs text-rose-500"></p>
    </div>

    <div>
        <x-input-label value="Soru Metni" />
        <textarea name="question_text" rows="2" required x-model="questionText"
            class="w-full resize-none rounded-lg border border-[var(--border-subtle)] bg-[var(--card)] px-3 py-2.5 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
        <x-input-error :messages="$errors->get('question_text')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label value="Soru Tipi" />
        <select name="type" x-model="type" class="rounded-lg border border-[var(--border-subtle)] bg-[var(--card)] px-3 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
            <option value="single_choice">Tekli Seçim</option>
            <option value="multi_choice">Çoklu Seçim</option>
            <option value="text">Serbest Metin</option>
            <option value="email">E-posta</option>
            <option value="file">Dosya Yükleme</option>
        </select>
        <p class="mt-1 text-xs text-[var(--muted)]">
            Teklifin gönderileceği adres, flow'daki "E-posta" tipindeki sorudan alınır —
            her flow'da tam olarak bir e-posta sorusu olmalı.
        </p>
        <p class="mt-1 text-xs text-[var(--muted)]" x-show="type === 'file'" x-cloak>
            Ziyaretçi yalnızca PDF, DOCX, CSV veya XLSX (maks. 5 MB) yükleyebilir.
        </p>
    </div>

    <template x-if="type !== 'text' && type !== 'email' && type !== 'file'">
        <div>
            <x-input-label value="Seçenekler ve Dallanma (bu seçilirse → şu soruya git)" />
            <div class="space-y-2">
                <template x-for="(opt, index) in options" :key="index">
                    <div class="flex gap-2">
                        <input type="text" :name="`options[${index}]`" x-model="opt.text" placeholder="Seçenek metni"
                            class="block w-1/2 rounded-lg border border-[var(--border-subtle)] bg-[var(--card)] px-3 py-2 text-sm placeholder:text-[var(--muted)] transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        <select :name="`next_logic[${opt.text}]`" x-model="opt.next"
                            class="block w-1/2 rounded-lg border border-[var(--border-subtle)] bg-[var(--card)] px-3 py-2 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            <option value="">Sıradaki soru (varsayılan)</option>
                            @foreach ($flow->questions as $q)
                                @if (! $question || $q->id !== $question->id)
                                    <option value="{{ $q->id }}">#{{ $q->order }} — {{ \Illuminate\Support\Str::limit($q->question_text, 40) }}</option>
                                @endif
                            @endforeach
                        </select>
                        <button type="button" @click="options.splice(index, 1)" class="shrink-0 rounded-lg p-2 text-[var(--muted)] transition hover:bg-rose-500/10 hover:text-rose-500">
                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                        </button>
                    </div>
                </template>
            </div>
            <button type="button" @click="options.push({text: '', next: ''})" class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 hover:text-brand-700">
                <i data-lucide="plus" class="h-4 w-4"></i> Seçenek ekle
            </button>
            <x-input-error :messages="$errors->get('options')" class="mt-1.5" />
        </div>
    </template>

    <div class="flex justify-end gap-3 pt-1">
        @if ($question)
            <button type="button" @click="editing = false" class="text-sm font-medium text-[var(--muted)] hover:text-[var(--text)]">İptal</button>
        @endif
        <x-primary-button>{{ $question ? 'Güncelle' : 'Soruyu Ekle' }}</x-primary-button>
    </div>
</form>
