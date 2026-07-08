<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widget API'sinin oturuma bağlı çağrıları (answers/abandon/complete),
     * kolayca sahtelenebilen bir Origin/Referer başlığı dışında hiçbir kanıt
     * istemiyordu — sıralı session ID'leri tahmin edilip başka bir kiracının
     * oturumuna cevap enjekte edilebiliyordu (güvenlik denetimi H1). Bu sütun,
     * SessionController::store()'un tek seferlik döndürdüğü rastgele token'ın
     * hash'ini tutar; sonraki her çağrıda bu token zorunlu tutulur.
     */
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->string('access_token_hash')->nullable()->after('visitor_hash');
        });
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropColumn('access_token_hash');
        });
    }
};
