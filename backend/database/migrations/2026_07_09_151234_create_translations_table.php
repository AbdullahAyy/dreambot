<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Widget'ın sabit arayüz metinleri (buton/placeholder/durum ekranları) için
 * TR/EN karşılıkları — superadmin panelindeki "Çeviriler" ekranından
 * düzenlenir. `key` sabit bir küme (widget kodu bu anahtarları kullanıyor);
 * ekranda yeni anahtar eklenmiyor, sadece mevcutların tr/en metni düzenleniyor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('description')->nullable();
            $table->text('tr');
            $table->text('en')->nullable();
            $table->timestamps();
        });

        $now = now();

        DB::table('translations')->insert(array_map(fn (array $row) => [
            ...$row,
            'en' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], [
            ['key' => 'open_chat', 'description' => 'Kapalı bubble erişilebilirlik etiketi', 'tr' => 'Sohbeti aç'],
            ['key' => 'close', 'description' => 'Panel başlığındaki kapat butonu', 'tr' => 'Kapat'],
            ['key' => 'usually_replies', 'description' => 'Panel başlığı altındaki durum metni', 'tr' => 'Genellikle hemen yanıtlar'],
            ['key' => 'question_progress', 'description' => 'İlerleme çubuğu üstü — {current}/{total} yer tutucularını kullanın', 'tr' => 'Soru {current}/{total}'],
            ['key' => 'answer_placeholder', 'description' => 'Serbest metin / "Diğer" giriş kutusu placeholder', 'tr' => 'Cevabınızı yazın…'],
            ['key' => 'email_placeholder', 'description' => 'E-posta sorusu placeholder', 'tr' => 'ornek@eposta.com'],
            ['key' => 'email_invalid', 'description' => 'Geçersiz e-posta uyarısı', 'tr' => 'Lütfen geçerli bir e-posta adresi girin.'],
            ['key' => 'back', 'description' => '"Diğer" giriş ekranındaki geri butonu', 'tr' => 'Geri'],
            ['key' => 'send', 'description' => 'Serbest metin/e-posta/"Diğer" gönder butonu', 'tr' => 'Gönder'],
            ['key' => 'continue', 'description' => 'Çoklu seçim devam et butonu', 'tr' => 'Devam Et'],
            ['key' => 'thanks_title', 'description' => 'Teşekkürler ekranı başlığı', 'tr' => 'Teşekkürler!'],
            ['key' => 'thanks_body', 'description' => 'Teşekkürler ekranı açıklaması', 'tr' => 'Bilgileriniz alındı, size özel teklifimizi en kısa sürede e-posta ile ileteceğiz.'],
            ['key' => 'empty_flow', 'description' => 'Botta soru akışı yokken gösterilen mesaj', 'tr' => 'Bu chatbot için henüz bir soru akışı hazırlanmadı.'],
            ['key' => 'error_generic', 'description' => 'Genel hata ekranı mesajı', 'tr' => 'Bir şeyler ters gitti, lütfen daha sonra tekrar deneyin.'],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
