<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Faz 10 madde 7: dosya yükleme soru tipi. `questions.type` bir MySQL
 * ENUM olduğu için (bkz. 2026_07_07_120000_add_email_type_to_questions_table.php
 * ile aynı desen) uygulama katmanındaki validasyona (`QuestionController`)
 * "file" eklemek tek başına yetmiyor — DB burada da genişletilmeli, aksi
 * halde insert "Data truncated for column 'type'" hatasıyla patlıyor
 * (yerel testte tespit edildi).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE questions MODIFY type ENUM('single_choice', 'multi_choice', 'text', 'email', 'file') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE questions MODIFY type ENUM('single_choice', 'multi_choice', 'text', 'email') NOT NULL");
    }
};
