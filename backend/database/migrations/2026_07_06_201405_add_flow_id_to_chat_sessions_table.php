<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bir chat_session, oluşturulduğu anda hangi flow (versiyon) ile başladıysa
     * ona sabitlenir. Bu olmadan, bir flow yeni versiyon yayınlandığında devam
     * eden oturumların hangi soru setini takip ettiği belirsizleşirdi
     * (Faz 2.4 "flow versiyonlama" gereksinimi).
     */
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->foreignId('flow_id')->nullable()->after('bot_id')->constrained('question_flows')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('flow_id');
        });
    }
};
