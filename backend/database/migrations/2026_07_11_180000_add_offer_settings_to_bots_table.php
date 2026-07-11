<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 10: Teklif Mektubu "Ayarlar" bölümü — CC adresi, gönderim
 * bildirimi ve bot bazlı özel SMTP (kullanıcı kendi e-posta adresinden
 * gönderebilsin diye). `smtp_password` `'encrypted'` cast'li tutulacak
 * (bkz. Bot::casts()), IntegrationSetting'deki hassas alanlarla aynı desen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->string('offer_cc_email')->nullable()->after('offer_custom_html');
            $table->boolean('offer_notify_on_send')->default(false)->after('offer_cc_email');
            $table->string('offer_notify_email')->nullable()->after('offer_notify_on_send');

            $table->boolean('smtp_enabled')->default(false)->after('offer_notify_email');
            $table->string('smtp_host')->nullable()->after('smtp_enabled');
            $table->unsignedSmallInteger('smtp_port')->nullable()->after('smtp_host');
            $table->string('smtp_username')->nullable()->after('smtp_port');
            $table->text('smtp_password')->nullable()->after('smtp_username');
            $table->string('smtp_encryption')->nullable()->after('smtp_password');
            $table->string('smtp_from_address')->nullable()->after('smtp_encryption');
            $table->string('smtp_from_name')->nullable()->after('smtp_from_address');
        });
    }

    public function down(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn([
                'offer_cc_email', 'offer_notify_on_send', 'offer_notify_email',
                'smtp_enabled', 'smtp_host', 'smtp_port', 'smtp_username',
                'smtp_password', 'smtp_encryption', 'smtp_from_address', 'smtp_from_name',
            ]);
        });
    }
};
