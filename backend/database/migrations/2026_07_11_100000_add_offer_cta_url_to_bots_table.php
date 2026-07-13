<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            // CTA butonunun gideceği adres — boşsa client'ın web sitesine,
            // o da yoksa mailto:'a düşülür (bkz. OfferTemplateRenderer::resolveCtaUrl).
            $table->string('offer_cta_url')->nullable()->after('offer_cta_label');
        });
    }

    public function down(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn('offer_cta_url');
        });
    }
};
