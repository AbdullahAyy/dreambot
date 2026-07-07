<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * R4 revizyonu: paket bilgileri artık clients.packages JSON kolonu yerine
 * yapılandırılmış bir tabloda tutuluyor (AI'nın kaliteli teklif üretebilmesi
 * için ad+fiyat'tan fazlasına ihtiyaç var: fiyat tipi, açıklama, özellikler,
 * teslim süresi, hedef kitle).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->enum('price_type', ['fixed', 'starting_from', 'monthly'])->default('fixed');
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->string('delivery_time')->nullable();
            $table->string('target_audience')->nullable();
            $table->timestamps();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('packages');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->json('packages')->nullable();
        });

        Schema::dropIfExists('packages');
    }
};
