<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 10: Teklif Mektubu "Ayarlar" bölümünde AI'a verilecek ekstra/
 * detaylı bilgi alanı — mevcut `ai_tone` ile aynı model (Client), çünkü
 * AI prompt'u zaten client bazında kuruluyor (bkz. OfferPromptBuilder).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->text('ai_extra_info')->nullable()->after('ai_tone');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('ai_extra_info');
        });
    }
};
