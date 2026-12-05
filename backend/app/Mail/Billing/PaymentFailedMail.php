<?php

namespace App\Mail\Billing;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Dunning (B7): her başarısız yenileme denemesinde kart güncelleme linkiyle.
 * `$final`: son deneme de başarısız oldu, abonelik iptal edildi.
 */
class PaymentFailedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $subscription, public float $amount, public bool $final = false)
    {
        $this->onQueue('mail');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->final
            ? config('product.name').': ödeme alınamadığı için aboneliğiniz sona erdi'
            : config('product.name').': abonelik ödemeniz alınamadı');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.billing.payment-failed', with: [
            'productName' => config('product.name'),
            'companyName' => $this->subscription->client->company_name,
            'amount' => number_format($this->amount, 2, ',', '.'),
            'final' => $this->final,
            'nextRetryAt' => $this->subscription->next_retry_at,
            'cardUrl' => route('panel.subscription.card'),
            'checkoutUrl' => route('panel.subscription.checkout'),
        ]);
    }
}
