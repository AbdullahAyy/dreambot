<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * B8 (yol-haritasi.md Faz 1.4): callback replay koruması yalnızca
     * uygulama seviyesindeydi; aynı callback eşzamanlı iki kez gelirse
     * çift kayıt oluşabiliyordu. NULL değerler unique index'e takılmaz.
     *
     * Mevcut veride çakışma varsa index eklenmez ve migration hangi
     * kayıtların elle incelenmesi gerektiğini söyleyerek durur — veriye
     * otomatik dokunulmaz (ödeme kaydı silmek/değiştirmek muhasebe kararı).
     */
    public function up(): void
    {
        $duplicates = DB::table('subscription_payments')
            ->select('conversation_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('conversation_id')
            ->groupBy('conversation_id')
            ->having('total', '>', 1)
            ->pluck('total', 'conversation_id');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'subscription_payments.conversation_id için çakışan kayıtlar var, unique index eklenmedi. '
                .'Elle inceleyin: '.$duplicates->map(fn ($total, $id) => "{$id} ({$total} kayıt)")->implode(', ')
            );
        }

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->unique('conversation_id');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropUnique(['conversation_id']);
        });
    }
};
