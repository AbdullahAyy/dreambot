<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Roadmap'teki "sessions" tablosu, Laravel'in kendi (PHP) oturum tablosuyla
     * isim çakıştığı için "chat_sessions" olarak adlandırıldı.
     */
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained('bots')->cascadeOnDelete();
            $table->string('visitor_hash')->index();
            $table->string('ip_hash')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->enum('status', ['open', 'completed', 'abandoned'])->default('open');
            $table->foreignId('last_question_id')->nullable()->constrained('questions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};
