<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 3b: ödeme akışları.
 *
 * - payment_checkouts: başlatılan her Checkout Form (token ↔ conversationId,
 *   amaç, plan/dönem/tutar). Callback ve webhook aynı kayda düşer; önceki
 *   2 saatlik cache eşlemesinin yerini alır (webhook saatler sonra da gelebilir).
 * - subscriptions: fiyat kilidi (B6: next_price), plan değişikliği (B5:
 *   pending_plan_id, credit_balance), dunning (B7).
 * - subscription_payments: ödeme türü ve iyzico_payment_id unique (B8 devamı).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_checkouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('purpose'); // subscribe | card_update | recovery
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('billing_period')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('conversation_id')->unique();
            $table->string('token')->nullable()->unique();
            $table->string('status')->default('pending'); // pending | succeeded | failed
            $table->string('completed_via')->nullable(); // callback | webhook
            $table->timestamp('completed_at')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamps();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->decimal('next_price', 10, 2)->nullable()->after('price');
            $table->timestamp('next_price_applies_from')->nullable()->after('next_price');
            $table->foreignId('pending_plan_id')->nullable()->after('plan_id')->constrained('plans')->nullOnDelete();
            $table->string('pending_billing_period')->nullable()->after('billing_period');
            $table->decimal('credit_balance', 10, 2)->default(0)->after('next_price_applies_from');
            $table->timestamp('payment_failed_at')->nullable()->after('canceled_at');
            $table->unsignedTinyInteger('dunning_attempts')->default(0)->after('payment_failed_at');
            $table->timestamp('next_retry_at')->nullable()->after('dunning_attempts');
        });

        // Mevcut past_due abonelikler dunning takvimine ertesi gün girer.
        DB::table('subscriptions')->where('status', 'past_due')->update([
            'payment_failed_at' => now(),
            'next_retry_at' => now()->startOfDay()->addDay(),
        ]);

        Schema::table('subscription_payments', function (Blueprint $table) {
            // initial | renewal | upgrade | card_verification
            $table->string('type')->default('initial')->after('status');
            $table->unique('iyzico_payment_id');
        });

        DB::table('subscription_payments')->where('conversation_id', 'like', 'renew-%')->update(['type' => 'renewal']);
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropUnique(['iyzico_payment_id']);
            $table->dropColumn('type');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pending_plan_id');
            $table->dropColumn([
                'next_price', 'next_price_applies_from', 'pending_billing_period', 'credit_balance',
                'payment_failed_at', 'dunning_attempts', 'next_retry_at',
            ]);
        });

        Schema::dropIfExists('payment_checkouts');
    }
};
