<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Panel "Raporlar" ekranındaki huni özetinin Excel çıktısı — soru bazlı
 * ulaşma/cevaplama sayılarını tek bir tabloda listeler (grafik/dağılım
 * verisi Excel'e taşınmıyor, PDF çıktısında görsel olarak sunuluyor).
 */
class ReportSummaryExport implements FromCollection, WithHeadings
{
    public function __construct(private readonly Collection $questionFunnel)
    {
    }

    public function collection(): Collection
    {
        return $this->questionFunnel->map(fn (array $row) => [
            $row['question_text'],
            $row['reached'],
            $row['answered'],
            $row['reached'] > 0 ? round($row['answered'] / $row['reached'] * 100, 1).'%' : '—',
        ]);
    }

    public function headings(): array
    {
        return ['Soru', 'Ulaşan', 'Cevaplayan', 'Cevaplama Oranı'];
    }
}
