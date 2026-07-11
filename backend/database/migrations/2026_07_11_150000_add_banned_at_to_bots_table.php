<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 10: superadmin "ban" mekanizması. Superadmin bir botu pasife
 * çektiğinde `banned_at` de doldurulur — bot sahibi bu doluyken kendi
 * panelinden botu bir daha aktif edemez, yalnızca superadmin (aktif
 * ederken `banned_at`'i temizler) geri açabilir. `is_active` tek başına
 * yeterli değildi çünkü kullanıcının KENDİ pasife aldığı bir botla
 * superadmin'in banladığı bot ayırt edilemiyordu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->timestamp('banned_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn('banned_at');
        });
    }
};
