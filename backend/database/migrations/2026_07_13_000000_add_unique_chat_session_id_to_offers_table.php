<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SessionController::complete()'te düzeltilen bir yarış durumu (bkz.
 * güvenlik denetimi), eşzamanlı iki isteğin aynı oturum için iki kez
 * ProcessOfferJob dispatch edip iki `offers` satırı oluşturmasına izin
 * veriyordu. Bu migration hem kaydı DB seviyesinde bir daha imkansız
 * kılıyor hem de geçmişte bu şekilde oluşmuş olabilecek kopyaları temizliyor.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicateIds = DB::table('offers')
            ->select('id')
            ->whereNotIn('id', function ($query) {
                $query->selectRaw('MAX(id)')
                    ->from('offers')
                    ->groupBy('chat_session_id');
            })
            ->pluck('id');

        if ($duplicateIds->isNotEmpty()) {
            DB::table('offers')->whereIn('id', $duplicateIds)->delete();
        }

        Schema::table('offers', function (Blueprint $table) {
            $table->unique('chat_session_id');
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropUnique(['chat_session_id']);
        });
    }
};
