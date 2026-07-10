<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eski `plan` string kolonu deprecated (bkz. plan_id/Plan) — yeni
     * abonelikler artık bunu hiç doldurmuyor. NOT NULL kalması,
     * SubscriptionController::startCheckout()'un yeni abonelik satırı
     * oluşturmasını "Field 'plan' doesn't have a default value" hatasıyla
     * kırıyordu (canlıda görüldü).
     */
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('plan')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('plan')->nullable(false)->change();
        });
    }
};
