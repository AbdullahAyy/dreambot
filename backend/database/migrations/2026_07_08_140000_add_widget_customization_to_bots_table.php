<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            // bottom-right | bottom-left — widget iframe'inin host sayfadaki konumu.
            $table->string('position')->default('bottom-right')->after('theme_color');
            // Ziyaretçi sayfaya geldikten kaç saniye sonra widget kendiliğinden
            // açılsın. null/0 = otomatik açılmaz, ziyaretçi tıklayarak açar.
            $table->unsignedSmallInteger('auto_open_seconds')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn(['position', 'auto_open_seconds']);
        });
    }
};
