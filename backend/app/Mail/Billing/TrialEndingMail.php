<?php

namespace App\Mail\Billing;

use App\Models\Subscription;
use App\Services\Billing\SubscriptionLifecycle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Deneme süresinin bitmesine 3 gün / 1 gün kala hatırlatma (K6). */
class TrialEndingMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $subscription)
    {
        $this->onQueue('mail');
    }

    public function envelope(): Envelope
    {
        $days = SubscriptionLifecycle::daysLeft($this->subscription->trial_ends_at);

        return new Envelope(
            subject: config('product.name').': ücretsiz deneme sürenizin bitmesine '.$days.' gün kaldı',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.billing.trial-ending', with: [
            'productName' => config('product.name'),
            'companyName' => $this->subscription->client->company_name,
            'daysLeft' => SubscriptionLifecycle::daysLeft($this->subscription->trial_ends_at),
            'trialEndsAt' => $this->subscription->trial_ends_at,
            'url' => route('panel.subscription.checkout'),
        ]);
    }
}
