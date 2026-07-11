<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            // key => özel metin — sadece dolu olan anahtarlar platform
            // genelindeki Translation değerinin üzerine yazar (bkz.
            // Api\V1\BotController::show, WidgetTextController).
            $table->json('widget_strings')->nullable()->after('widget_font');
        });
    }

    public function down(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn('widget_strings');
        });
    }
};
