<?php

namespace App\Mail;

use App\Models\Offer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Claude'un ürettiği teklifi ziyaretçiye ileten e-posta (Görev 6.1).
 * `offer->ai_raw_response`, ProcessOfferJob'ın kaydettiği ham JSON
 * (`{subject, body_html, price_range, recommended_package}`).
 */
class OfferMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Offer $offer) {}

    public function envelope(): Envelope
    {
        $raw = json_decode($this->offer->ai_raw_response, true) ?? [];
        $bot = $this->offer->chatSession->bot;

        return new Envelope(
            subject: $raw['subject'] ?? 'Size özel teklifimiz',
            replyTo: $bot->email_reply_to ? [$bot->email_reply_to] : [],
        );
    }

    public function content(): Content
    {
        $bot = $this->offer->chatSession->bot;

        return new Content(
            view: 'emails.offer',
            with: [
                'bot' => $bot,
                'client' => $bot->client,
                'bodyHtml' => $this->offer->offer_html,
            ],
        );
    }
}
