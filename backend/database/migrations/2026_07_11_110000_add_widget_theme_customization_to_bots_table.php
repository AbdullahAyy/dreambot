<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            // 'dark' | 'light' — bkz. App\Models\Bot::WIDGET_THEMES.
            $table->string('widget_theme')->default('dark')->after('theme_color');
            // Boşsa seçili temanın varsayılan arka planı kullanılır (widget/src/utils/theme.js).
            $table->string('widget_bg_color', 7)->nullable()->after('widget_theme');
            // bkz. App\Models\Bot::WIDGET_FONTS / widget/src/utils/fonts.js.
            $table->string('widget_font')->default('system')->after('widget_bg_color');
        });
    }

    public function down(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn(['widget_theme', 'widget_bg_color', 'widget_font']);
        });
    }
};
