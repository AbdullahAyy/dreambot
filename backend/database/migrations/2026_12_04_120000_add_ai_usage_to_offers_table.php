<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 2.7: her teklif için Claude token kullanımı ve o anki fiyatlarla
 * hesaplanmış maliyet (USD). Maliyet üretim anında yazılır; fiyatlar
 * sonradan değişse bile geçmiş kayıtlar değişmez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->string('ai_model', 100)->nullable()->after('ai_raw_response');
            $table->unsignedInteger('ai_input_tokens')->nullable()->after('ai_model');
            $table->unsignedInteger('ai_output_tokens')->nullable()->after('ai_input_tokens');
            $table->unsignedInteger('ai_cache_write_tokens')->nullable()->after('ai_output_tokens');
            $table->unsignedInteger('ai_cache_read_tokens')->nullable()->after('ai_cache_write_tokens');
            $table->decimal('ai_cost_usd', 12, 6)->nullable()->after('ai_cache_read_tokens');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropColumn([
                'ai_model', 'ai_input_tokens', 'ai_output_tokens',
                'ai_cache_write_tokens', 'ai_cache_read_tokens', 'ai_cost_usd',
            ]);
        });
    }
};
