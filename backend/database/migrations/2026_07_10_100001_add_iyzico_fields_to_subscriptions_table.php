<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * İyzico entegrasyonu için: `plan_id` artık asıl kaynak, eski `plan`
     * string kolonu (baslangic/ajans/kurumsal) geriye dönük uyumluluk için
     * bu fazda silinmiyor. Mevcut satırlar aşağıda otomatik olarak yeni
     * `plans` tablosuna map'lenir — boş tabloda no-op'tur.
     */
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            $table->string('billing_period')->nullable()->after('plan_id'); // monthly | yearly
            $table->string('card_token')->nullable()->after('card_exp_year');
            $table->string('card_user_key')->nullable()->after('card_token');
        });

        $legacyPlans = [
            'baslangic' => ['name' => 'Başlangıç', 'monthly_price' => 0, 'yearly_price' => 0],
            'ajans' => ['name' => 'Ajans', 'monthly_price' => 990, 'yearly_price' => 9900],
            'kurumsal' => ['name' => 'Kurumsal', 'monthly_price' => 2490, 'yearly_price' => 24900],
        ];

        $slugToId = [];

        foreach ($legacyPlans as $slug => $attributes) {
            $slugToId[$slug] = DB::table('plans')->insertGetId([
                'name' => $attributes['name'],
                'slug' => $slug,
                'monthly_price' => $attributes['monthly_price'],
                'yearly_price' => $attributes['yearly_price'],
                'is_active' => true,
                'sort_order' => array_search($slug, array_keys($legacyPlans), true),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($slugToId as $slug => $planId) {
            DB::table('subscriptions')->where('plan', $slug)->update([
                'plan_id' => $planId,
                'billing_period' => 'monthly',
            ]);
        }

        // Eski `plan` değeri yukarıdaki üç değerden biri değilse (beklenmeyen
        // veri) yine de bir plana bağlansın diye en düşük fiyatlıya düşer.
        DB::table('subscriptions')->whereNull('plan_id')->update([
            'plan_id' => $slugToId['baslangic'],
            'billing_period' => 'monthly',
        ]);
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['billing_period', 'card_token', 'card_user_key']);
        });
    }
};
