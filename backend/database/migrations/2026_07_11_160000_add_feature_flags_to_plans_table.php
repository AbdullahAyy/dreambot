<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 10: "Planlar" ekranında hangi özelliklere erişilebildiğini
 * toggle'lama. Mevcut `features` kolonu serbest metin (pazarlama amaçlı
 * "bu planda şunlar var" listesi) olduğu için gerçek bir yetki kontrolü
 * için karıştırılmadan ayrı bir kolon eklendi — bkz. Plan::TOGGLEABLE_FEATURES.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->json('feature_flags')->nullable()->after('features');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('feature_flags');
        });
    }
};
