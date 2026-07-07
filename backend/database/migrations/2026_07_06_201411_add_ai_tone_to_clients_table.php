<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Roadmap'in orijinal clients şemasında yoktu; Faz 2.5'in "ton/üslup tercihi"
     * girdisi için gerekiyor (OfferPromptBuilder'ın Faz 5'te kullanacağı alan).
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('ai_tone')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('ai_tone');
        });
    }
};
