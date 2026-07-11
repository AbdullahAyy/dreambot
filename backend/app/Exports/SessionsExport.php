<?php

namespace App\Exports;

use App\Models\Bot;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Panel "Oturumlar" ekranındaki listenin Excel çıktısı — SessionController::index()
 * ile aynı sorguyu (bot bazlı, en yeniden eskiye) kullanır, sayfalama olmadan tamamı.
 */
class SessionsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private readonly Bot $bot)
    {
    }

    public function collection(): Collection
    {
        return $this->bot->chatSessions()
            ->withCount('answers')
            ->with('offer')
            ->orderByDesc('started_at')
            ->get();
    }

    public function headings(): array
    {
        return ['Oturum ID', 'Durum', 'Başlangıç', 'Tamamlanma', 'Cevaplanan Soru', 'Teklif Durumu'];
    }

    public function map($session): array
    {
        $statusLabels = ['open' => 'Devam Ediyor', 'completed' => 'Tamamlandı', 'abandoned' => 'Yarıda Bırakıldı'];
        $offerLabels = ['queued' => 'Gönderiliyor', 'sent' => 'Gönderildi', 'failed' => 'Gönderilemedi'];

        return [
            $session->id,
            $statusLabels[$session->status] ?? $session->status,
            $session->started_at?->format('d.m.Y H:i') ?? '',
            $session->completed_at?->format('d.m.Y H:i') ?? '',
            $session->answers_count,
            $session->offer ? ($offerLabels[$session->offer->email_status] ?? $session->offer->email_status) : '',
        ];
    }
}
