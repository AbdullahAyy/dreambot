<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use Illuminate\Console\Command;

/**
 * Kullanıcının iptal ettiği (cancel_at_period_end) ve ödenmiş dönemi bitmiş
 * abonelikleri `canceled` durumuna geçirir (yol-haritasi.md Faz 1.4, B1).
 *
 * Bu komuttan önce iptal yalnızca yenileme tahsilatını durduruyordu;
 * abonelik `active` kaldığı için ürün süresiz ücretsiz kullanılabiliyordu.
 *
 * Durum her abonelik için ayrı ayrı update() ile yazılır, toplu UPDATE ile
 * değil: Subscription::booted()'daki `updated` event'i client'ın botlarını
 * pasife çekiyor, toplu sorgu bu event'i tetiklemezdi. `canceled` olan
 * client'ı EnsureOnboardingComplete panelde plan seçimine yönlendirir.
 */
class ExpireCanceledSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire-canceled';

    protected $description = 'İptal edilmiş ve dönemi bitmiş abonelikleri sonlandırır, botlarını pasife çeker.';

    public function handle(): int
    {
        $expired = Subscription::query()
            ->where('cancel_at_period_end', true)
            ->whereIn('status', ['active', 'trialing', 'past_due'])
            ->whereNotNull('current_period_ends_at')
            ->where('current_period_ends_at', '<=', now())
            ->get();

        foreach ($expired as $subscription) {
            $subscription->update(['status' => 'canceled']);

            $this->info("Abonelik #{$subscription->id} dönem sonunda iptal edildi.");
        }

        return self::SUCCESS;
    }
}
