<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 3a: abonelik durum makinesi (bkz. App\Services\Billing\SubscriptionLifecycle).
 *
 * - Deneme süresi (K6): trial_ends_at ve hatırlatma e-postalarının gönderim zamanları.
 * - İptal: `cancel_at_period_end` bayrağı yerine `cancel_scheduled` durumu; iptal
 *   zamanı ve isteğe bağlı neden saklanır.
 * - bots.paused_at: abonelik pasife düştüğü için duraklatılan botlar. Ödeme
 *   gelince yalnızca bunlar (ve superadmin'in banlamadıkları) geri açılır.
 *
 * Mevcut veri dönüşümü:
 * - active + cancel_at_period_end → cancel_scheduled
 * - past_due + cancel_at_period_end → canceled (zaten pasif; iptal istenmişti)
 * - trialing (eski anlamı: plan seçilmiş, ödeme yapılmamış) → deneme süresi
 *   kaydın oluşturulduğu andan 14 gün olarak yazılır; süresi geçmişse komut
 *   bir sonraki çalışmada `expired`'a çeker. Böylece kimseye geriye dönük
 *   beklenmedik bir erişim açılmaz.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->timestamp('trial_ends_at')->nullable()->after('status');
            $table->timestamp('trial_reminder_3d_sent_at')->nullable()->after('trial_ends_at');
            $table->timestamp('trial_reminder_1d_sent_at')->nullable()->after('trial_reminder_3d_sent_at');
            $table->timestamp('cancel_requested_at')->nullable()->after('current_period_ends_at');
            $table->string('cancellation_reason', 500)->nullable()->after('cancel_requested_at');
            $table->timestamp('canceled_at')->nullable()->after('cancellation_reason');
        });

        DB::table('subscriptions')->where('cancel_at_period_end', true)->where('status', 'active')
            ->update(['status' => 'cancel_scheduled', 'cancel_requested_at' => DB::raw('updated_at')]);
        DB::table('subscriptions')->where('cancel_at_period_end', true)->where('status', 'past_due')
            ->update(['status' => 'canceled', 'canceled_at' => DB::raw('updated_at')]);
        DB::table('subscriptions')->where('status', 'trialing')
            ->update(['trial_ends_at' => DB::raw('DATE_ADD(created_at, INTERVAL 14 DAY)')]);

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('cancel_at_period_end');
        });

        Schema::table('bots', function (Blueprint $table) {
            $table->timestamp('paused_at')->nullable()->after('banned_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->boolean('cancel_at_period_end')->default(false)->after('current_period_ends_at');
        });

        DB::table('subscriptions')->where('status', 'cancel_scheduled')
            ->update(['status' => 'active', 'cancel_at_period_end' => true]);
        DB::table('subscriptions')->where('status', 'expired')->update(['status' => 'trialing']);

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'trial_ends_at', 'trial_reminder_3d_sent_at', 'trial_reminder_1d_sent_at',
                'cancel_requested_at', 'cancellation_reason', 'canceled_at',
            ]);
        });

        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn('paused_at');
        });
    }
};
