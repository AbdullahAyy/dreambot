<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 10: 2FA (TOTP, ör. Google Authenticator) — `two_factor_secret` ve
 * `two_factor_recovery_codes` `'encrypted'` cast'li tutuluyor (bkz.
 * User::casts()), IntegrationSetting'deki hassas alanlarla aynı desen.
 * `two_factor_confirmed_at` doluysa 2FA gerçekten etkin sayılır — secret
 * üretilip QR gösterildiği an değil, kullanıcı ilk kodu doğru girdiğinde.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']);
        });
    }
};
