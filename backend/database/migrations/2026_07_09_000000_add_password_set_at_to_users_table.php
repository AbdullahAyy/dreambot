<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // null: kullanıcı hiç kendi şifresini belirlememiş (ör. Google ile
            // kayıt olmuş, gerçek şifreyi bilmiyor — bkz. PasswordController /
            // ProfileController::destroy). Var olan kullanıcılar geriye dönük
            // "şifresi var" kabul edilir (aşağıdaki backfill).
            $table->timestamp('password_set_at')->nullable()->after('password');
        });

        // Google ile bağlı hesapların gerçek bir şifre belirlediğini bilmiyoruz
        // (linke bağlanma anında normal kayıttan mı geldi yoksa doğrudan Google
        // ile mi oluşturuldu ayırt edilemiyor) — güvenli taraf: null bırak,
        // "şifre belirle" akışına düşsünler. google_id'siz herkes zaten kendi
        // şifresini elle girmiş demektir.
        DB::table('users')->whereNull('google_id')->update(['password_set_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password_set_at');
        });
    }
};
