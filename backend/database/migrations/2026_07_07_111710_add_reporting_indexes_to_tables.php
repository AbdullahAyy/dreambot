<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 7 raporlama sorguları için composite index'ler (Görev 7.3).
 * bot_id/chat_session_id tekli kolonları zaten FK olduğu için InnoDB
 * tarafından örtük olarak indexli — burada eklenen, rapor sorgularının
 * gerçekte filtrelediği kolon çiftleri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->index(['bot_id', 'status']);
            $table->index(['bot_id', 'started_at']);
        });

        Schema::table('chat_session_events', function (Blueprint $table) {
            $table->index(['event_type', 'created_at']);
        });

        Schema::table('site_visits', function (Blueprint $table) {
            $table->index(['bot_id', 'visited_at']);
        });
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropIndex(['bot_id', 'status']);
            $table->dropIndex(['bot_id', 'started_at']);
        });

        Schema::table('chat_session_events', function (Blueprint $table) {
            $table->dropIndex(['event_type', 'created_at']);
        });

        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropIndex(['bot_id', 'visited_at']);
        });
    }
};
