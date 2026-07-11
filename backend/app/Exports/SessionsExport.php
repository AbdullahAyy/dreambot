<?php

namespace App\Exports;

use App\Models\Bot;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Panel "Oturumlar" ekranındaki listenin Excel çıktısı — SessionController::index()
 * ile aynı sorguyu (bot bazlı, en yeniden eskiye) kullanır, sayfalama olmadan tamamı.
 *
 * maatwebsite/excel şu an PHP 8.5 ile uyumsuz (phpoffice/phpspreadsheet ^1.30
 * üzerine kilitli, o da PHP <8.5 istiyor) — bu yüzden PhpSpreadsheet
 * doğrudan kullanılıyor, ince bir wrapper katmanı olmadan.
 */
class SessionsExport
{
    private const HEADINGS = ['Oturum ID', 'Durum', 'Başlangıç', 'Tamamlanma', 'Cevaplanan Soru', 'Teklif Durumu'];

    private const STATUS_LABELS = ['open' => 'Devam Ediyor', 'completed' => 'Tamamlandı', 'abandoned' => 'Yarıda Bırakıldı'];

    private const OFFER_LABELS = ['queued' => 'Gönderiliyor', 'sent' => 'Gönderildi', 'failed' => 'Gönderilemedi'];

    public function __construct(private readonly Bot $bot)
    {
    }

    public function toSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::HEADINGS, null, 'A1');

        $sessions = $this->bot->chatSessions()
            ->withCount('answers')
            ->with('offer')
            ->orderByDesc('started_at')
            ->get();

        $row = 2;
        foreach ($sessions as $session) {
            $sheet->fromArray([
                $session->id,
                self::STATUS_LABELS[$session->status] ?? $session->status,
                $session->started_at?->format('d.m.Y H:i') ?? '',
                $session->completed_at?->format('d.m.Y H:i') ?? '',
                $session->answers_count,
                $session->offer ? (self::OFFER_LABELS[$session->offer->email_status] ?? $session->offer->email_status) : '',
            ], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
