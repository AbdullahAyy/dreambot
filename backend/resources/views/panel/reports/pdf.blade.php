<!DOCTYPE html>
{{-- dompdf CSS değişkenlerini (var(--...)) desteklemiyor, bu yüzden bu şablon
     panelin geri kalanından bağımsız, sabit renklerle yazıldı. --}}
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .muted { color: #64748b; font-size: 11px; }
        .section { margin-top: 18px; }
        .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        table.summary td { padding: 6px 10px; border: 1px solid #e2e8f0; }
        table.summary td.label { color: #64748b; width: 40%; }
        table.funnel th, table.funnel td { padding: 6px 8px; border: 1px solid #e2e8f0; text-align: left; }
        table.funnel th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; color: #64748b; }
    </style>
</head>
<body>
    <h1>Rapor Özeti</h1>
    <p class="muted">{{ $bot->name }} — {{ $from->format('d.m.Y') }} – {{ $to->format('d.m.Y') }} aralığı</p>

    @if ($summary)
        <div class="section">
            <p class="section-title">Huni Özeti</p>
            <table class="summary">
                <tr><td class="label">Site Ziyareti</td><td>{{ $summary['site_visits'] }}</td></tr>
                <tr><td class="label">Widget Açılışı</td><td>{{ $summary['widget_opened'] }}</td></tr>
                <tr><td class="label">Tamamlanan</td><td>{{ $summary['completed'] }}</td></tr>
                <tr><td class="label">Yarıda Bırakılan</td><td>{{ $summary['abandoned'] }}</td></tr>
                <tr><td class="label">Devam Eden</td><td>{{ $summary['in_progress'] }}</td></tr>
                <tr><td class="label">Açılma Oranı</td><td>{{ $summary['open_rate'] !== null ? $summary['open_rate'].'%' : '—' }}</td></tr>
            </table>
        </div>
    @endif

    <div class="section">
        <p class="section-title">Soru Bazlı Huni</p>
        @if ($questionFunnel->isEmpty())
            <p class="muted">Bu aralıkta veri bulunamadı.</p>
        @else
            <table class="funnel">
                <thead>
                    <tr>
                        <th>Soru</th>
                        <th>Ulaşan</th>
                        <th>Cevaplayan</th>
                        <th>Terk Oranı</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($questionFunnel as $row)
                        <tr>
                            <td>{{ $row['question_text'] }}</td>
                            <td>{{ $row['reached'] }}</td>
                            <td>{{ $row['answered'] }}</td>
                            <td>{{ $row['drop_rate'] !== null ? $row['drop_rate'].'%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</body>
</html>
