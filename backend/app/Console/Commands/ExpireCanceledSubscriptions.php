<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\Billing\SubscriptionLifecycle;
use Illuminate\Console\Command;

/**
 * `cancel_scheduled` durumundaki ve ödenmiş dönemi bitmiş abonelikleri
 * `canceled` yapar (yol-haritasi.md B1). Botları SubscriptionLifecycle
 * duraklatır; client'ı EnsureOnboardingComplete plan seçimine yönlendirir.
 * Komut çalışana kadar geçen sürede de Subscription::isActive() bu
 * abonelikleri pasif sayar.
 */
class ExpireCanceledSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire-canceled';

    protected $description = 'İptal edilmiş ve dönemi bitmiş abonelikleri sonlandırır, botlarını pasife çeker.';

    public function handle(SubscriptionLifecycle $lifecycle): int
    {
        $expired = Subscription::query()
            ->where('status', Subscription::CANCEL_SCHEDULED)
            ->whereNotNull('current_period_ends_at')
            ->where('current_period_ends_at', '<=', now())
            ->get();

        foreach ($expired as $subscription) {
            $lifecycle->endCanceled($subscription);

            $this->info("Abonelik #{$subscription->id} dönem sonunda iptal edildi.");
        }

        return self::SUCCESS;
    }
}
