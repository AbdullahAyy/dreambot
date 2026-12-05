<?php

namespace App\Console\Commands;

use App\Mail\Billing\TrialEndingMail;
use App\Models\Subscription;
use App\Services\Billing\SubscriptionLifecycle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Kartsız deneme süresi (K6):
 * - bitişe 3 gün ve 1 gün kala hatırlatma e-postası (her biri bir kez),
 * - süre dolunca `expired` + botların duraklatılması (SubscriptionLifecycle).
 *
 * Saatlik çalışır. Hatırlatmalar gönderim zamanıyla işaretlendiği için komut
 * tekrar çalışsa da e-posta tekrar gitmez. Süre dolduğu anda panel zaten
 * kapanır (Subscription::isActive), komut durumu ve botları kalıcı hale getirir.
 */
class ProcessTrials extends Command
{
    protected $signature = 'subscriptions:process-trials';

    protected $description = 'Deneme süresi hatırlatmalarını gönderir ve süresi dolan denemeleri sonlandırır.';

    public function handle(SubscriptionLifecycle $lifecycle): int
    {
        $now = now();

        $this->remind('trial_reminder_3d_sent_at', $now->copy()->addDay(), $now->copy()->addDays(3));
        $this->remind('trial_reminder_1d_sent_at', $now, $now->copy()->addDay());

        $expired = Subscription::query()
            ->where('status', Subscription::TRIALING)
            ->where('trial_ends_at', '<=', $now)
            ->get();

        foreach ($expired as $subscription) {
            $lifecycle->expireTrial($subscription);
            $this->info("Abonelik #{$subscription->id}: deneme süresi sona erdi.");
        }

        return self::SUCCESS;
    }

    /** Deneme bitişi (from, to] aralığında olan ve bu hatırlatmayı almamış aboneliklere. */
    private function remind(string $sentColumn, \DateTimeInterface $from, \DateTimeInterface $to): void
    {
        $subscriptions = Subscription::query()
            ->with('client.users')
            ->where('status', Subscription::TRIALING)
            ->whereNull($sentColumn)
            ->where('trial_ends_at', '>', $from)
            ->where('trial_ends_at', '<=', $to)
            ->get();

        foreach ($subscriptions as $subscription) {
            $recipients = $subscription->client->users->where('role', 'user')->pluck('email')->filter();

            if ($recipients->isNotEmpty()) {
                Mail::to($recipients->all())->queue(new TrialEndingMail($subscription));
            }

            // Durum değil, yalnızca bildirim zamanı: doğrudan yazılabilir.
            $subscription->forceFill([$sentColumn => now()])->save();
        }
    }
}
