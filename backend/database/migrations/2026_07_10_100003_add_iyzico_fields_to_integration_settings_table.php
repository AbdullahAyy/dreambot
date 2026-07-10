<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * İyzico API anahtarı/secret'ı — mevcut anthropic_api_key ile aynı
     * desende, superadmin panelinden yönetilir (bkz.
     * App\Providers\DynamicSettingsServiceProvider).
     */
    public function up(): void
    {
        Schema::table('integration_settings', function (Blueprint $table) {
            $table->text('iyzico_api_key')->nullable();
            $table->text('iyzico_secret_key')->nullable();
            $table->boolean('iyzico_sandbox')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('integration_settings', function (Blueprint $table) {
            $table->dropColumn(['iyzico_api_key', 'iyzico_secret_key', 'iyzico_sandbox']);
        });
    }
};
