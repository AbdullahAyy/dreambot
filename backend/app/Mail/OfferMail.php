<?php

namespace App\Mail;

use App\Models\Offer;
use App\Services\OfferTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Claude'un ürettiği teklifi ziyaretçiye ileten e-posta (Görev 6.1).
 * Gövde, bot'un Teklif Mektubu ekranında seçtiği şablona göre
 * (OfferTemplateRenderer) üretilir — 3 hazır tasarımdan biri veya
 * bot'un kendi özel HTML'i (bkz. app/Models/Bot.php offer_template).
 */
class OfferMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Offer $offer) {}

    public function envelope(): Envelope
    {
        $bot = $this->offer->chatSession->bot;

        return new Envelope(
            subject: $this->offer->templateData()['subject'],
            replyTo: $bot->email_reply_to ? [$bot->email_reply_to] : [],
        );
    }

    public function content(): Content
    {
        $bot = $this->offer->chatSession->bot;
        $recipient = $this->offer->recipientEmail() ?? '';

        $renderedHtml = app(OfferTemplateRenderer::class)
            ->render($bot, $this->offer->templateData(), $recipient);

        return new Content(
            view: 'emails.offer-wrapper',
            with: ['renderedHtml' => $renderedHtml],
        );
    }
}
