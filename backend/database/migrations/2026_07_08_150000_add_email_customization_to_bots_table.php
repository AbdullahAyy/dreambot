<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            // Teklif e-postasının sonuna eklenen serbest metin imza/kapanış bloğu.
            $table->text('email_signature')->nullable()->after('welcome_message');
            // Ziyaretçi teklif e-postasını yanıtlarsa gideceği adres (Reply-To).
            $table->string('email_reply_to')->nullable()->after('email_signature');
        });
    }

    public function down(): void
    {
        Schema::table('bots', function (Blueprint $table) {
            $table->dropColumn(['email_signature', 'email_reply_to']);
        });
    }
};
