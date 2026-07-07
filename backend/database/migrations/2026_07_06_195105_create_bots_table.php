<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('name');
            $table->string('public_key')->unique();
            // MVP: bot başına tek allowed origin. Çoklu domain (staging/prod) ihtiyacı
            // doğarsa ayrı bir bot_domains tablosuna geçilecek.
            $table->string('domain')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('mascot_image')->nullable();
            $table->string('theme_color')->nullable();
            $table->text('welcome_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bots');
    }
};
