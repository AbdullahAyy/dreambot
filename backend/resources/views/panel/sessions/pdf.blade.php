<!DOCTYPE html>
{{-- dompdf CSS değişkenlerini (var(--...)) desteklemiyor, bu yüzden bu şablon
     panelin geri kalanından bağımsız, sabit renklerle yazıldı — Tailwind da
     burada derlenmiyor, tamamen ham CSS. --}}
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .muted { color: #64748b; font-size: 11px; }
        .section { margin-top: 18px; }
        .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; margin-bottom: 10px; }
        table.summary { width: 100%; border-collapse: collapse; }
        table.summary td { padding: 6px 10px; border: 1px solid #e2e8f0; }
        table.summary td.label { color: #64748b; width: 30%; }
        .qa-item { border: 1px solid #e2e8f0; border-radius: 4px; padding: 8px 10px; margin-bottom: 8px; }
        .qa-question { font-weight: bold; }
        .qa-answer { color: #5935d1; margin-top: 3px; }
        .qa-empty { color: #94a3b8; margin-top: 3px; }
        .offer-html { border: 1px solid #e2e8f0; padding: 10px; margin-top: 8px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 10px; font-weight: bold; }
        .badge-open { background: #fef3c7; color: #92400e; }
        .badge-completed { background: #d1fae5; color: #065f46; }
        .badge-abandoned { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <h1>Oturum #{{ $session->id }}</h1>
    <p class="muted">{{ $session->bot->name }} — {{ now()->format('d.m.Y H:i') }} itibarıyla oluşturuldu</p>

    <div class="section">
        <table class="summary">
            <tr>
                <td class="label">Durum</td>
                <td><span class="badge badge-{{ $session->status }}">{{ $statusLabels[$session->status] ?? $session->status }}</span></td>
            </tr>
            <tr>
                <td class="label">Başlangıç</td>
                <td>{{ $session->started_at?->format('d.m.Y H:i') ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Tamamlanma</td>
                <td>{{ $session->completed_at?->format('d.m.Y H:i') ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Cevaplanan Soru</td>
                <td>{{ $session->answers->count() }}{{ $flowQuestions->count() ? '/'.$flowQuestions->count() : '' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <p class="section-title">Sorular ve Cevaplar</p>
        @forelse ($flowQuestions as $question)
            @php $answer = $answersByQuestion->get($question->id); @endphp
            <div class="qa-item">
                <p class="qa-question">{{ $question->question_text }}</p>
                @if ($answer && $question->type === 'file')
                    @php $fileMeta = json_decode($answer->answer_value, true); @endphp
                    <p class="qa-answer">{{ $fileMeta['original_name'] ?? 'Dosya yüklendi' }}</p>
                @elseif ($answer)
                    @php
                        $decoded = json_decode($answer->answer_value, true);
                        $displayValue = is_array($decoded) ? implode(', ', $decoded) : $answer->answer_value;
                    @endphp
                    <p class="qa-answer">{{ $displayValue }}</p>
                @else
                    <p class="qa-empty">Yanıtlanmadı</p>
                @endif
            </div>
        @empty
            <p class="muted">Bu oturum için soru akışı bilgisi bulunamadı.</p>
        @endforelse
    </div>

    <div class="section">
        <p class="section-title">Oluşturulan Teklif</p>
        @if (! $offer)
            <p class="muted">Bu oturum için henüz bir teklif oluşturulmadı.</p>
        @else
            @if ($offerMeta)
                <table class="summary">
                    @if (! empty($offerMeta['subject']))
                        <tr><td class="label">Konu</td><td>{{ $offerMeta['subject'] }}</td></tr>
                    @endif
                    @if (! empty($offerMeta['price_range']))
                        <tr><td class="label">Fiyat Aralığı</td><td>{{ $offerMeta['price_range'] }}</td></tr>
                    @endif
                    @if (! empty($offerMeta['recommended_package']))
                        <tr><td class="label">Önerilen Paket</td><td>{{ $offerMeta['recommended_package'] }}</td></tr>
                    @endif
                </table>
            @endif
            @if ($offer->offer_html)
                <div class="offer-html">{!! $offer->offer_html !!}</div>
            @endif
        @endif
    </div>
</body>
</html>
