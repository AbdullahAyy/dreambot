<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Panel "Raporlar" ekranındaki huni özetinin Excel çıktısı — soru bazlı
 * ulaşma/cevaplama sayılarını tek bir tabloda listeler (grafik/dağılım
 * verisi Excel'e taşınmıyor, PDF çıktısında görsel olarak sunuluyor).
 *
 * bkz. SessionsExport'taki not: maatwebsite/excel yerine PhpSpreadsheet
 * doğrudan kullanılıyor (PHP 8.5 uyumluluğu için).
 */
class ReportSummaryExport
{
    private const HEADINGS = ['Soru', 'Ulaşan', 'Cevaplayan', 'Cevaplama Oranı'];

    public function __construct(private readonly Collection $questionFunnel)
    {
    }

    public function toSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::HEADINGS, null, 'A1');

        $row = 2;
        foreach ($this->questionFunnel as $item) {
            $sheet->fromArray([
                $item['question_text'],
                $item['reached'],
                $item['answered'],
                $item['reached'] > 0 ? round($item['answered'] / $item['reached'] * 100, 1).'%' : '—',
            ], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'D') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
