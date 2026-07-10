<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Iyzico\IyzicoClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Vadesi gelen abonelikleri saklı kartla (cardUserKey/cardToken) otomatik
 * tahsil eder — aylık planlar 1 ay, yıllık planlar 12 ay ilerletilir.
 * Günlük çalışır (bkz. routes/console.php), her abonelik için mevcut
 * dönemde zaten başarılı bir ödeme var mı kontrol ederek aynı günde iki kez
 * tetiklenirse çift tahsilat yapılmasını önler.
 */
class ChargeDueSubscriptions extends Command
{
    protected $signature = 'subscriptions:charge-due';

    protected $description = 'Süresi dolan abonelikleri kayıtlı kart ile yeniden tahsil eder.';

    public function handle(IyzicoClient $iyzico): int
    {
        $dueSubscriptions = Subscription::query()
            ->where('status', 'active')
            ->where('cancel_at_period_end', false)
            ->whereNotNull('card_token')
            ->whereNotNull('current_period_ends_at')
            ->where('current_period_ends_at', '<=', now())
            ->get();

        foreach ($dueSubscriptions as $subscription) {
            $alreadyPaid = $subscription->payments()
                ->where('status', 'succeeded')
                ->where('created_at', '>=', $subscription->current_period_starts_at)
                ->exists();

            if ($alreadyPaid) {
                continue;
            }

            $amount = $subscription->pricingPlan->priceFor($subscription->billing_period);
            $conversationId = 'renew-'.$subscription->id.'-'.now()->timestamp;

            try {
                $payment = $iyzico->chargeStoredCard($subscription, $amount, $conversationId);
            } catch (Throwable $e) {
                $this->recordFailure($subscription, $amount, $conversationId, $e->getMessage());

                continue;
            }

            if ($payment->getStatus() === 'success') {
                $months = $subscription->renewalIntervalMonths();

                try {
                    DB::transaction(function () use ($subscription, $amount, $months, $payment, $conversationId): void {
                        $subscription->update([
                            'current_period_starts_at' => $subscription->current_period_ends_at,
                            'current_period_ends_at' => $subscription->current_period_ends_at->copy()->addMonthsNoOverflow($months),
                            'price' => $amount,
                            'status' => 'active',
                        ]);

                        SubscriptionPayment::create([
                            'subscription_id' => $subscription->id,
                            'client_id' => $subscription->client_id,
                            'amount' => $amount,
                            'status' => 'succeeded',
                            'iyzico_payment_id' => $payment->getPaymentId(),
                            'conversation_id' => $conversationId,
                            'paid_at' => now(),
                        ]);
                    });

                    $this->info("Abonelik #{$subscription->id} yenilendi ({$amount} TRY).");
                } catch (Throwable $e) {
                    // iyzico'da tahsilat GERÇEKTEN başarılı oldu ama yerel
                    // kayıt başarısız oldu — abone sessizce past_due'a
                    // düşürülüp ertesi gün tekrar tahsil edilmemeli (çift
                    // tahsilat riski). Kritik seviyede loglayıp elle
                    // mutabakat için iyzico_payment_id'yi kaydediyoruz;
                    // dönem/durum burada DEĞİŞTİRİLMEZ (aynı kalır) ki komut
                    // bu aboneliği tekrar denemeye çalışmasın — manuel
                    // müdahale gerekir.
                    Log::critical('İyzico tahsilatı başarılı oldu ama abonelik güncellenemedi — manuel mutabakat gerekiyor.', [
                        'subscription_id' => $subscription->id,
                        'iyzico_payment_id' => $payment->getPaymentId(),
                        'conversation_id' => $conversationId,
                        'amount' => $amount,
                        'exception' => $e->getMessage(),
                    ]);

                    $this->error("Abonelik #{$subscription->id}: tahsilat alındı ama kayıt başarısız — manuel kontrol gerekiyor (iyzico_payment_id: {$payment->getPaymentId()}).");
                }
            } else {
                $this->recordFailure($subscription, $amount, $conversationId, $payment->getErrorMessage());
            }
        }

        return self::SUCCESS;
    }

    protected function recordFailure(Subscription $subscription, float $amount, string $conversationId, ?string $reason): void
    {
        $subscription->update(['status' => 'past_due']);

        SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'client_id' => $subscription->client_id,
            'amount' => $amount,
            'status' => 'failed',
            'conversation_id' => $conversationId,
            'failure_reason' => $reason,
        ]);

        // Kod hook noktası — bu fazda otomatik e-posta bildirimi yok, sadece
        // status past_due'a düşüyor ve bir sonraki günlük çalıştırmada
        // tekrar denenecek.
        $this->warn("Abonelik #{$subscription->id} tahsilatı başarısız: {$reason}");
    }
}
