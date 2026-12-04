<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ödeme sağlayıcısına (iyzico) gerçek alıcı telefonu gönderebilmek için
     * (yol-haritasi.md Faz 1.4, B2). E.164 biçiminde saklanır (+905xxxxxxxxx).
     * Mevcut client'larda boş kalır; profil formunda zorunlu olduğu için
     * bir sonraki profil kaydında doldurulur.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('billing_phone', 20)->nullable()->after('billing_postal_code');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('billing_phone');
        });
    }
};
