<?php

namespace App\Jobs;

use App\Mail\OfferMail;
use App\Models\Offer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * ProcessOfferJob teklifi oluşturduktan sonra dispatch eder (Görev 6.1).
 * Alıcı adresi, oturumun cevapları arasından `type=email` olan soruya verilen
 * cevaptan bulunur (bkz. roadmap.md Faz 6 notu — bu tip Faz 6 sırasında eklendi).
 */
class SendOfferEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly int $offerId) {}

    public function handle(): void
    {
        $offer = Offer::with('chatSession.answers.question')->findOrFail($this->offerId);

        // Retry güvenliği: Mail::send() başarılı olduktan SONRA aşağıdaki
        // email_status güncellemesi bir sebeple (DB blip, timeout) başarısız
        // olup job retry edilirse, bu kontrol olmasaydı ziyaretçiye ikinci
        // bir teklif e-postası daha giderdi.
        if ($offer->email_status === 'sent') {
            return;
        }

        $recipient = $this->resolveRecipientEmail($offer);

        if ($recipient === null) {
            // Flow'da e-posta sorusu yok ya da ziyaretçi geçersiz bir değer
            // verdi — tekrar denemenin bir faydası yok, tries'ı burada bitiriyoruz.
            $offer->update([
                'email_status' => 'failed',
                'error_message' => 'Ziyaretçi geçerli bir e-posta adresi paylaşmadı (flow\'da e-posta sorusu olmayabilir).',
            ]);

            return;
        }

        Mail::to($recipient)->send(new OfferMail($offer));

        $offer->update(['email_status' => 'sent', 'sent_at' => now(), 'error_message' => null]);
    }

    protected function resolveRecipientEmail(Offer $offer): ?string
    {
        $answer = $offer->chatSession->answers->first(
            fn ($answer) => $answer->question->type === 'email',
        );

        if (! $answer || ! filter_var($answer->answer_value, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $answer->answer_value;
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendOfferEmailJob failed', [
            'offer_id' => $this->offerId,
            'error' => $exception->getMessage(),
        ]);

        Offer::whereKey($this->offerId)->update([
            'email_status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }
}
