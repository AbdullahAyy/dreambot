<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-[var(--text)]">Oturum #{{ $session->id }}</h2>
                <p class="text-xs text-[var(--muted)]">{{ $session->bot->name }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('panel.sessions.export.pdf', $session) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--page)]">
                    <i data-lucide="file-down" class="h-4 w-4"></i> PDF Olarak İndir
                </a>
                <a href="{{ route('panel.sessions.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--card)] px-4 py-2.5 text-sm font-semibold text-[var(--text)] transition hover:bg-[var(--page)]">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i> Tüm Oturumlar
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $statusLabels = ['open' => 'Devam Ediyor', 'completed' => 'Tamamlandı', 'abandoned' => 'Yarıda Bırakıldı'];
        $statusClasses = [
            'open' => 'bg-amber-500/10 text-amber-400',
            'completed' => 'bg-emerald-500/10 text-emerald-400',
            'abandoned' => 'bg-rose-500/10 text-rose-400',
        ];
        $offerLabels = ['queued' => 'Gönderiliyor', 'sent' => 'Gönderildi', 'failed' => 'Gönderilemedi'];
        $offerClasses = [
            'queued' => 'bg-amber-500/10 text-amber-400',
            'sent' => 'bg-emerald-500/10 text-emerald-400',
            'failed' => 'bg-rose-500/10 text-rose-400',
        ];

        $answersByQuestion = $session->answers->keyBy('question_id');
        $offer = $session->offer;
        $offerMeta = $offer?->ai_raw_response ? json_decode($offer->ai_raw_response, true) : null;
    @endphp

    <div class="space-y-6">
        {{-- Özet --}}
        <section class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                <p class="text-xs font-medium text-[var(--muted)]">Durum</p>
                <p class="mt-1.5">
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$session->status] ?? 'bg-[var(--card2)] text-[var(--muted)]' }}">
                        {{ $statusLabels[$session->status] ?? $session->status }}
                    </span>
                </p>
            </div>
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                <p class="text-xs font-medium text-[var(--muted)]">Başlangıç</p>
                <p class="mt-1 text-sm font-semibold text-[var(--text)]">{{ $session->started_at?->format('d.m.Y H:i') ?? '—' }}</p>
            </div>
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                <p class="text-xs font-medium text-[var(--muted)]">Tamamlanma</p>
                <p class="mt-1 text-sm font-semibold text-[var(--text)]">{{ $session->completed_at?->format('d.m.Y H:i') ?? '—' }}</p>
            </div>
            <div class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-5">
                <p class="text-xs font-medium text-[var(--muted)]">Cevaplanan Soru</p>
                <p class="mt-1 text-sm font-semibold text-[var(--text)]">{{ $session->answers->count() }}{{ $flowQuestions->count() ? '/'.$flowQuestions->count() : '' }}</p>
            </div>
        </section>

        {{-- Sorular ve cevaplar --}}
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Sorular ve Cevaplar</h2>

            @if ($flowQuestions->isEmpty())
                <p class="mt-4 text-sm text-[var(--muted)]">Bu oturum için soru akışı bilgisi bulunamadı.</p>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($flowQuestions as $question)
                        @php $answer = $answersByQuestion->get($question->id); @endphp
                        <div class="rounded-xl border border-[var(--border-subtle)] bg-[var(--page)] p-4">
                            <p class="text-sm font-medium text-[var(--text)]">{{ $question->question_text }}</p>
                            @if ($answer && $question->type === 'file')
                                @php $fileMeta = json_decode($answer->answer_value, true); @endphp
                                <a href="{{ route('panel.sessions.answers.download', [$session, $answer]) }}"
                                    class="mt-1.5 inline-flex items-center gap-1.5 text-sm font-medium text-[var(--accent-strong)] hover:underline">
                                    <i data-lucide="paperclip" class="h-3.5 w-3.5"></i>
                                    {{ $fileMeta['original_name'] ?? 'Dosyayı indir' }}
                                    @if (! empty($fileMeta['size']))
                                        <span class="text-xs text-[var(--muted)]">({{ number_format($fileMeta['size'] / 1024, 0) }} KB)</span>
                                    @endif
                                </a>
                            @elseif ($answer)
                                @php
                                    $decoded = json_decode($answer->answer_value, true);
                                    $displayValue = is_array($decoded) ? implode(', ', $decoded) : $answer->answer_value;
                                @endphp
                                <p class="mt-1.5 text-sm text-[var(--accent-strong)]">{{ $displayValue }}</p>
                            @else
                                <p class="mt-1.5 text-sm text-[var(--muted)]">Yanıtlanmadı</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Oluşturulan teklif --}}
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Oluşturulan Teklif</h2>

            @if (! $offer)
                <p class="mt-4 text-sm text-[var(--muted)]">Bu oturum için henüz bir teklif oluşturulmadı.</p>
            @elseif (! $offerMeta && ! $offer->offer_html)
                <p class="mt-4 text-sm text-[var(--muted)]">Teklif içeriği oluşturulamadı{{ $offer->error_message ? ' — aşağıdaki e-posta durumuna bakın' : '' }}.</p>
            @else
                <div class="mt-4 space-y-4">
                    @if ($offerMeta)
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            @if (! empty($offerMeta['subject']))
                                <div>
                                    <p class="text-xs font-medium text-[var(--muted)]">Konu</p>
                                    <p class="mt-1 text-sm text-[var(--text)]">{{ $offerMeta['subject'] }}</p>
                                </div>
                            @endif
                            @if (! empty($offerMeta['price_range']))
                                <div>
                                    <p class="text-xs font-medium text-[var(--muted)]">Fiyat Aralığı</p>
                                    <p class="mt-1 text-sm text-[var(--text)]">{{ $offerMeta['price_range'] }}</p>
                                </div>
                            @endif
                            @if (! empty($offerMeta['recommended_package']))
                                <div>
                                    <p class="text-xs font-medium text-[var(--muted)]">Önerilen Paket</p>
                                    <p class="mt-1 text-sm text-[var(--text)]">{{ $offerMeta['recommended_package'] }}</p>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($offer->offer_html)
                        <div class="overflow-hidden rounded-xl border border-[var(--border-subtle)]">
                            <div class="border-b border-[var(--border-subtle)] bg-[var(--page)] px-4 py-2 text-xs font-medium text-[var(--muted)]">
                                Gönderilen e-postanın içeriği
                            </div>
                            <div class="bg-white p-5 text-slate-800">
                                {!! $offer->offer_html !!}
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </section>

        {{-- E-posta durumu --}}
        <section class="rounded-2xl bg-[var(--card)] shadow-sm shadow-black/10 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">E-posta Durumu</h2>

            @if (! $offer || ! $offer->email_status)
                <p class="mt-4 text-sm text-[var(--muted)]">Henüz bir e-posta gönderim denemesi yok.</p>
            @else
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $offerClasses[$offer->email_status] ?? 'bg-[var(--card2)] text-[var(--muted)]' }}">
                        {{ $offerLabels[$offer->email_status] ?? $offer->email_status }}
                    </span>
                    @if ($recipientEmail)
                        <span class="text-xs text-[var(--muted)]">Alıcı: {{ $recipientEmail }}</span>
                    @endif
                    @if ($offer->sent_at)
                        <span class="text-xs text-[var(--muted)]">{{ $offer->sent_at->format('d.m.Y H:i') }}</span>
                    @endif
                </div>

                @if ($offer->email_status === 'failed' && $offer->error_message)
                    <p class="mt-3 rounded-lg bg-rose-500/10 px-3 py-2 text-xs text-rose-400">{{ $offer->error_message }}</p>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
