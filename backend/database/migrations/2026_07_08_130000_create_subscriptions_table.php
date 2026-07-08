<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Client'ın dreambot'a olan aboneliği — henüz bir ödeme sağlayıcısına
     * (iyzico/Stripe vb.) bağlı değil. Kart alanları (brand/last4/exp) bir
     * sağlayıcının tokenizasyon/webhook adımından dönecek, ASLA ham kart
     * numarası ya da CVV burada tutulmaz.
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('plan'); // baslangic | ajans | kurumsal
            $table->string('status')->default('trialing'); // trialing | active | past_due | canceled
            $table->decimal('price', 10, 2)->nullable();
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);

            // Ödeme sağlayıcısı bağlandığında dolacak alanlar.
            $table->string('payment_provider')->nullable();
            $table->string('payment_provider_customer_id')->nullable();
            $table->string('card_brand')->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->unsignedTinyInteger('card_exp_month')->nullable();
            $table->unsignedSmallInteger('card_exp_year')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
