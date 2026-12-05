<?php

namespace App\Mail\Billing;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/** Fiyat değişikliği bildirimi (B6): yeni fiyat ve yürürlüğe gireceği yenileme. */
class PriceChangeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Subscription $subscription,
        public float $oldPrice,
        public float $newPrice,
        public Carbon $effectiveAt,
    ) {
        $this->onQueue('mail');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('product.name').': abonelik fiyatınız değişiyor');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.billing.price-change', with: [
            'productName' => config('product.name'),
            'companyName' => $this->subscription->client->company_name,
            'planName' => $this->subscription->pricingPlan?->name,
            'periodLabel' => $this->subscription->billing_period === 'yearly' ? 'yıllık' : 'aylık',
            'oldPrice' => number_format($this->oldPrice, 2, ',', '.'),
            'newPrice' => number_format($this->newPrice, 2, ',', '.'),
            'effectiveAt' => $this->effectiveAt,
            'url' => route('panel.subscription.show'),
        ]);
    }
}
