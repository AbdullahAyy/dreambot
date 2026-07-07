<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Faz 6 sırasında bulunan boşluk: teklifi kime göndereceğimizi bilmemiz için
 * flow'un ziyaretçiden bir e-posta adresi toplayan bir sorusu olmalı. Roadmap'in
 * orijinal soru tipleri (single_choice/multi_choice/text) bunu karşılamıyordu —
 * "email" ayrı bir tip olarak eklendi (widget'ta email input, next_logic/options
 * text ile aynı şekilde null).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE questions MODIFY type ENUM('single_choice', 'multi_choice', 'text', 'email') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE questions MODIFY type ENUM('single_choice', 'multi_choice', 'text') NOT NULL");
    }
};
