<?php

namespace App\Jobs;

use App\Mail\OfferMail;
use App\Models\Bot;
use App\Models\Offer;
use App\Support\TenantContext;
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
 * cevaptan bulunur (bkz. docs/archive/roadmap.md Faz 6 notu — bu tip Faz 6 sırasında eklendi).
 */
class SendOfferEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly int $offerId)
    {
        $this->onQueue('mail');
    }

    public function handle(): void
    {
        $offer = Offer::with('chatSession.answers.question', 'chatSession.bot')->findOrFail($this->offerId);
        TenantContext::set($offer->chatSession->bot->client_id, $offer->chatSession->bot_id);

        // Retry güvenliği: Mail::send() başarılı olduktan SONRA aşağıdaki
        // email_status güncellemesi bir sebeple (DB blip, timeout) başarısız
        // olup job retry edilirse, bu kontrol olmasaydı ziyaretçiye ikinci
        // bir teklif e-postası daha giderdi.
        if ($offer->email_status === 'sent') {
            return;
        }

        $recipient = $offer->recipientEmail();

        if ($recipient === null) {
            // Flow'da e-posta sorusu yok ya da ziyaretçi geçersiz bir değer
            // verdi — tekrar denemenin bir faydası yok, tries'ı burada bitiriyoruz.
            $offer->update([
                'email_status' => 'failed',
                'error_message' => 'Ziyaretçi geçerli bir e-posta adresi paylaşmadı (flow\'da e-posta sorusu olmayabilir).',
            ]);

            return;
        }

        $bot = $offer->chatSession->bot;

        $mailer = Mail::mailer($this->resolveMailerName($bot));

        $mailable = new OfferMail($offer);

        // `from` bilinçli olarak Mailable üzerinde set ediliyor, global
        // `config(['mail.from' => ...])` DEĞİL — worker process'i tek bir
        // job için değil ardışık birçok job için yaşadığından, global
        // config'i mutasyona uğratmak bu bot'un "from" adresinin aynı
        // worker'daki SONRAKİ (farklı bir bot'a ait) mail gönderimine de
        // sızmasına yol açardı.
        if ($bot->smtp_enabled && filled($bot->smtp_from_address)) {
            $mailable->from($bot->smtp_from_address, $bot->smtp_from_name ?: $bot->name);
        }

        $pendingMail = $mailer->to($recipient);

        if (filled($bot->offer_cc_email)) {
            $pendingMail->cc($bot->offer_cc_email);
        }

        $pendingMail->send($mailable);

        $offer->update(['email_status' => 'sent', 'sent_at' => now(), 'error_message' => null]);

        $this->notifyOwnerIfEnabled($bot, $recipient);
    }

    /**
     * Bot'un kendi SMTP bilgileri girilmişse (Faz 10: "kendi e-posta
     * adresinden gönderebilsin") teklif o mailer üzerinden gider — aksi
     * halde platformun genel SMTP'si (bkz. DynamicSettingsServiceProvider)
     * kullanılmaya devam eder. Runtime'da `config()`'e yeni bir mailer
     * girişi enjekte edilip Mail::mailer() ile o isim çağrılıyor; bot
     * başına ayrı bir mailer adı kullanılması aynı worker sürecinde
     * ardışık işlenen farklı botların ayarlarının birbirini ezmesini önler.
     */
    private function resolveMailerName(Bot $bot): string
    {
        if (! $bot->smtp_enabled || blank($bot->smtp_host) || blank($bot->smtp_username) || blank($bot->smtp_password)) {
            return config('mail.default');
        }

        $mailerName = 'bot_smtp_'.$bot->id;

        config(["mail.mailers.{$mailerName}" => [
            'transport' => 'smtp',
            'host' => $bot->smtp_host,
            'port' => $bot->smtp_port ?: 587,
            'encryption' => $bot->smtp_encryption ?: null,
            'username' => $bot->smtp_username,
            'password' => $bot->smtp_password,
        ]]);

        return $mailerName;
    }

    /**
     * Teklif gönderildiğinde bot sahibine bilgilendirme maili — istenirse
     * (Faz 10 "Ayarlar" bölümü) ayrı bir adrese gönderilir. Bu maildeki
     * olası bir hata asıl teklif gönderimini (yukarıdaki `email_status`)
     * etkilememeli, bu yüzden sessizce loglanıp yutuluyor.
     */
    private function notifyOwnerIfEnabled(Bot $bot, string $recipient): void
    {
        if (! $bot->offer_notify_on_send || blank($bot->offer_notify_email)) {
            return;
        }

        try {
            Mail::raw("{$bot->name} botu üzerinden {$recipient} adresine bir teklif gönderildi.", function ($message) use ($bot) {
                $message->to($bot->offer_notify_email)->subject("Teklif gönderildi — {$bot->name}");
            });
        } catch (Throwable $e) {
            Log::warning('Teklif bildirim e-postası gönderilemedi', ['bot_id' => $bot->id, 'error' => $e->getMessage()]);
        }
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
