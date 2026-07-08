<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tek satırlık platform genelinde entegrasyon ayarları (Google OAuth,
     * SMTP, Claude API) — superadmin panelinden yönetilir, .env'deki
     * karşılıklarının yerini alır (bkz. App\Providers\DynamicSettingsServiceProvider).
     * Gizli alanlar (client_secret, mail_password, anthropic_api_key)
     * Eloquent'in 'encrypted' cast'ıyla şifreli saklanır.
     */
    public function up(): void
    {
        Schema::create('integration_settings', function (Blueprint $table) {
            $table->id();
            $table->string('google_client_id')->nullable();
            $table->text('google_client_secret')->nullable();
            $table->string('mail_host')->nullable();
            $table->unsignedSmallInteger('mail_port')->nullable();
            $table->string('mail_scheme')->nullable();
            $table->string('mail_username')->nullable();
            $table->text('mail_password')->nullable();
            $table->string('mail_from_address')->nullable();
            $table->string('mail_from_name')->nullable();
            $table->text('anthropic_api_key')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('integration_settings');
    }
};
