<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Faz 10: landing page fiyatlandırma bölümü artık statik metin yerine
 * gerçek Plan kayıtlarını render ediyor (bkz. routes/web.php '/' rotası,
 * welcome.blade.php). Mevcut 3 plan (baslangic/ajans/kurumsal) hiç
 * `features` girilmeden oluşturulmuştu (superadmin formunda bu alan
 * opsiyonel) — landing sayfasının eski sabit metniyle aynı görünmesi
 * için tek seferlik bir veri dolgusu. Bundan sonrası superadmin
 * "Planlar" ekranından düzenlenir.
 */
return new class extends Migration
{
    public function up(): void
    {
        $seed = [
            'baslangic' => ['1 aktif bot', 'Ayda 50 teklife kadar', 'Temel soru akışı', 'E-posta desteği'],
            'ajans' => ['5 aktif bota kadar', 'Sınırsız teklif', 'Özel soru akışı editörü', 'Gelişmiş huni raporları', 'Öncelikli destek'],
            'kurumsal' => ['Ajans planındaki her şey', 'Sınırsız bot', 'Özel entegrasyonlar', 'SLA garantisi & özel hesap yöneticisi'],
        ];

        foreach ($seed as $slug => $features) {
            DB::table('plans')
                ->where('slug', $slug)
                ->whereNull('features')
                ->update(['features' => json_encode($features, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        // Geriye dönük olarak features'ı boşaltmak veri kaybına yol
        // açar (superadmin bu arada düzenlemiş olabilir) — kasıtlı no-op.
    }
};
