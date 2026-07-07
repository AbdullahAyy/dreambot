<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * R1 revizyonu: Agency katmanı kaldırılıyor. Artık her kullanıcı doğrudan
 * kendi Client'ına (1-1) bağlı; agency_admin/client_user rolleri yerine
 * superadmin/user geliyor. Mevcut ortamda sadece demo veri olduğu için
 * (bkz. roadmap R1 kararı) veri-koruyan bir dönüşüm yazılmadı — bu migration
 * `migrate:fresh --seed` ile birlikte çalıştırılacak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agency_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agency_id');
        });

        DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin', 'user') NOT NULL");

        Schema::dropIfExists('agencies');
    }

    public function down(): void
    {
        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE users MODIFY role ENUM('agency_admin', 'client_user') NOT NULL");

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('agency_id')->nullable()->after('id')->constrained('agencies')->nullOnDelete();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('agency_id')->after('id')->constrained('agencies')->cascadeOnDelete();
        });
    }
};
