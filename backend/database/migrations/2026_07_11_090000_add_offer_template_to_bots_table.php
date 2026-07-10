<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            // 'classic' | 'modern' | 'corporate' | 'custom' — bkz. App\Models\Bot::OFFER_TEMPLATES.
            $table->string('offer_template')->default('classic')->after('email_reply_to');
            // 3 hazır şablonun ortak düzenlenebilir alanları — null ise şablonun
            // kendi varsayılan metni kullanılır (bkz. OfferTemplateRenderer).
            $table->string('offer_heading')->nullable()->after('offer_template');
            $table->text('offer_intro')->nullable()->after('offer_heading');
            $table->text('offer_closing')->nullable()->after('offer_intro');
            $table->string('offer_accent_color', 7)->nullable()->after('offer_closing');
            $table->string('offer_cta_label')->nullable()->after('offer_accent_color');
            $table->boolean('offer_show_mascot')->default(true)->after('offer_cta_label');
            // offer_template='custom' iken kullanılan, merge-tag içeren ham HTML.
            $table->longText('offer_custom_html')->nullable()->after('offer_show_mascot');
        });
    }

    public function down(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn([
                'offer_template',
                'offer_heading',
                'offer_intro',
                'offer_closing',
                'offer_accent_color',
                'offer_cta_label',
                'offer_show_mascot',
                'offer_custom_html',
            ]);
        });
    }
};
