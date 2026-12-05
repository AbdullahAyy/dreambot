<?php

namespace App\Console\Commands;

use App\Mail\Billing\PaymentFailedMail;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Billing\Pricing;
use App\Services\Billing\RenewalQuote;
use App\Services\Billing\SubscriptionLifecycle;
use App\Services\Iyzico\IyzicoGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Yenileme tahsilatı ve dunning (yol-haritasi.md B6, B7). Günlük çalışır.
 *
 * - `active` ve dönemi bitmiş abonelikler saklı kartla yenilenir. Tutar
 *   Pricing::renewal'dan gelir: kilitli fiyat, bildirilmiş fiyat
 *   değişikliği, bekleyen downgrade ve kredi bakiyesi dahil.
 * - Başarısız yenileme: abonelik past_due olur, botlar duraklar ve kart
 *   güncelleme linkli e-posta gider. Tekrar denemeler ilk başarısızlıktan
 *   1, 3 ve 7 gün sonra (`next_retry_at`); her başarısızlıkta e-posta;
 *   sonuncusu da başarısızsa abonelik `canceled`.
 *
 * Çift tahsilat koruması: aynı dönem için (dönem bitişi + deneme no)
 * başarılı bir yenileme kaydı varsa iyzico'ya hiç gidilmez. Ödeme kaydı
 * abonelik güncellemesinden önce ve ayrı yazılır: güncelleme başarısız
 * olsa da bir sonraki çalıştırma bu kaydı görüp tekrar tahsil etmez.
 */
class ChargeDueSubscriptions extends Command
{
    protected $signature = 'subscriptions:charge-due';

    protected $description = 'Süresi dolan abonelikleri kayıtlı kart ile yeniden tahsil eder, başarısızları dunning takvimiyle tekrar dener.';

    public function handle(IyzicoGateway $iyzico, SubscriptionLifecycle $lifecycle, Pricing $pricing): int
    {
        $now = now();

        // cancel_scheduled yenilenmez: dönem sonunda ExpireCanceledSubscriptions kapatır.
        $due = Subscription::query()
            ->with(['client.users', 'pricingPlan', 'pendingPlan'])
            ->whereNotNull('card_token')
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', Subscription::ACTIVE)
                    ->whereNotNull('current_period_ends_at')
                    ->where('current_period_ends_at', '<=', $now))
                ->orWhere(fn ($q) => $q->where('status', Subscription::PAST_DUE)
                    ->whereNotNull('next_retry_at')
                    ->where('next_retry_at', '<=', $now)))
            ->get();

        foreach ($due as $subscription) {
            $this->process($subscription, $iyzico, $lifecycle, $pricing);
        }

        return self::SUCCESS;
    }

    private function process(Subscription $subscription, IyzicoGateway $iyzico, SubscriptionLifecycle $lifecycle, Pricing $pricing): void
    {
        $periodKey = 'renew-'.$subscription->id.'-'.$subscription->current_period_ends_at?->format('YmdHis');

        $alreadyPaid = $subscription->payments()
            ->where('status', 'succeeded')
            ->where('type', SubscriptionPayment::RENEWAL)
            ->where('conversation_id', 'like', $periodKey.'-%')
            ->exists();

        if ($alreadyPaid) {
            return;
        }

        $quote = $pricing->renewal($subscription, $subscription->status === Subscription::PAST_DUE ? now() : null);
        $conversationId = $periodKey.'-a'.$subscription->dunning_attempts.'-'.Str::lower(Str::random(6));

        if ($quote->charge <= 0) {
            // Kredi bakiyesi yeniliyor: kart tahsilatı yok.
            $this->renewed($subscription, $quote, $lifecycle, $conversationId, null);

            return;
        }

        try {
            $payment = $iyzico->chargeStoredCard($subscription, $quote->charge, $conversationId, $quote->plan, $quote->billingPeriod);
        } catch (Throwable $e) {
            $this->failed($subscription, $quote, $lifecycle, $conversationId, $e->getMessage());

            return;
        }

        if ($payment->getStatus() !== 'success') {
            $this->failed($subscription, $quote, $lifecycle, $conversationId, $payment->getErrorMessage());

            return;
        }

        $this->renewed($subscription, $quote, $lifecycle, $conversationId, $payment->getPaymentId());
    }

    private function renewed(Subscription $subscription, RenewalQuote $quote, SubscriptionLifecycle $lifecycle, string $conversationId, ?string $paymentId): void
    {
        try {
            SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'client_id' => $subscription->client_id,
                'amount' => $quote->charge,
                'status' => 'succeeded',
                'type' => SubscriptionPayment::RENEWAL,
                'iyzico_payment_id' => $paymentId,
                'conversation_id' => $conversationId,
                'paid_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::critical('iyzico yenileme tahsilatı başarılı ama ödeme kaydı yazılamadı; elle mutabakat gerekiyor (çift tahsilat riski).', [
                'subscription_id' => $subscription->id,
                'iyzico_payment_id' => $paymentId,
                'conversation_id' => $conversationId,
                'amount' => $quote->charge,
                'exception' => $e->getMessage(),
            ]);
            $this->error("Abonelik #{$subscription->id}: tahsilat alındı ama ödeme kaydı yazılamadı (iyzico_payment_id: {$paymentId}).");

            return;
        }

        try {
            $lifecycle->renew($subscription, $quote);
            $this->info("Abonelik #{$subscription->id} yenilendi ({$quote->charge} TRY).");
        } catch (Throwable $e) {
            Log::critical('iyzico yenileme tahsilatı ve ödeme kaydı başarılı ama abonelik dönemi güncellenemedi; elle mutabakat gerekiyor.', [
                'subscription_id' => $subscription->id,
                'iyzico_payment_id' => $paymentId,
                'conversation_id' => $conversationId,
                'amount' => $quote->charge,
                'exception' => $e->getMessage(),
            ]);
            $this->error("Abonelik #{$subscription->id}: tahsilat ve ödeme kaydı başarılı ama dönem güncellenemedi.");
        }
    }

    private function failed(Subscription $subscription, RenewalQuote $quote, SubscriptionLifecycle $lifecycle, string $conversationId, ?string $reason): void
    {
        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'client_id' => $subscription->client_id,
            'amount' => $quote->charge,
            'status' => 'failed',
            'type' => SubscriptionPayment::RENEWAL,
            'conversation_id' => $conversationId,
            'failure_reason' => mb_substr((string) $reason, 0, 255),
        ]);

        $canceled = $lifecycle->markPastDue($subscription);

        $recipients = $subscription->client->users->where('role', 'user')->pluck('email')->filter();
        if ($recipients->isNotEmpty()) {
            Mail::to($recipients->all())->queue(new PaymentFailedMail($subscription->fresh() ?? $subscription, $quote->charge, $canceled));
        }

        $this->warn("Abonelik #{$subscription->id} tahsilatı başarısız".($canceled ? ' (son deneme, iptal edildi)' : '').": {$reason}");
    }
}
