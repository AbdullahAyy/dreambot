<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Iyzico\IyzicoClient;
use Illuminate\Console\Command;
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
        // 'past_due' de dahil: recordFailure() bir aboneliği past_due'a
        // düşürüyor ve kendi log mesajında "bir sonraki günlük çalıştırmada
        // tekrar denenecek" diyordu, ama sorgu yalnızca 'active' seçtiği
        // için bu hiç gerçekleşmiyordu — kartı bir kere reddedilen/geçici
        // hata alan abonelik sonsuza kadar tahsil edilmeden kalıyordu.
        $dueSubscriptions = Subscription::query()
            ->whereIn('status', ['active', 'past_due'])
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

                // Ödeme kaydı, dönem güncellemesinden AYRI ve ÖNCE yazılır
                // (artık ortak bir DB::transaction içinde değiller — bu
                // kasıtlı). Eskiden ikisi tek transaction'da olduğu için,
                // dönem update()'i herhangi bir sebeple hata verirse INSERT
                // de geri alınıyor, $alreadyPaid koruması bir sonraki
                // çalıştırmada hiçbir iz bulamayıp aynı kartı BİR DAHA
                // tahsil ediyordu (gerçek çift tahsilat). Şimdi ödeme kaydı
                // önce kalıcı hale geliyor; dönem güncellemesi sonradan
                // başarısız olsa bile $alreadyPaid bunu görüp aboneliği bir
                // daha tahsil etmeyecek.
                try {
                    SubscriptionPayment::create([
                        'subscription_id' => $subscription->id,
                        'client_id' => $subscription->client_id,
                        'amount' => $amount,
                        'status' => 'succeeded',
                        'iyzico_payment_id' => $payment->getPaymentId(),
                        'conversation_id' => $conversationId,
                        'paid_at' => now(),
                    ]);
                } catch (Throwable $e) {
                    Log::critical('İyzico tahsilatı başarılı oldu ama ödeme kaydı DB\'ye yazılamadı — manuel mutabakat gerekiyor (çift tahsilat riski).', [
                        'subscription_id' => $subscription->id,
                        'iyzico_payment_id' => $payment->getPaymentId(),
                        'conversation_id' => $conversationId,
                        'amount' => $amount,
                        'exception' => $e->getMessage(),
                    ]);

                    $this->error("Abonelik #{$subscription->id}: tahsilat alındı ama ödeme kaydı yazılamadı — manuel kontrol gerekiyor (iyzico_payment_id: {$payment->getPaymentId()}).");

                    continue;
                }

                try {
                    $subscription->update([
                        'current_period_starts_at' => $subscription->current_period_ends_at,
                        'current_period_ends_at' => $subscription->current_period_ends_at->copy()->addMonthsNoOverflow($months),
                        'price' => $amount,
                        'status' => 'active',
                    ]);

                    $this->info("Abonelik #{$subscription->id} yenilendi ({$amount} TRY).");
                } catch (Throwable $e) {
                    // Ödeme kaydı yukarıda zaten kalıcı oldu, bu yüzden
                    // $alreadyPaid komutun aboneliği bir daha tahsil etmesini
                    // engelleyecek — sadece dönem/durum güncellenemedi,
                    // manuel mutabakat gerekiyor.
                    Log::critical('İyzico tahsilatı ve ödeme kaydı başarılı oldu ama abonelik dönemi güncellenemedi — manuel mutabakat gerekiyor.', [
                        'subscription_id' => $subscription->id,
                        'iyzico_payment_id' => $payment->getPaymentId(),
                        'conversation_id' => $conversationId,
                        'amount' => $amount,
                        'exception' => $e->getMessage(),
                    ]);

                    $this->error("Abonelik #{$subscription->id}: tahsilat ve ödeme kaydı başarılı ama dönem güncellenemedi — manuel kontrol gerekiyor.");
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
