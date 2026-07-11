<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "file" (dosya yükleme) soru tipi için widget metinleri — bkz.
 * widget/src/utils/strings.js DEFAULT_STRINGS (aynı anahtarlarla senkron
 * tutulmalı) ve 2026_07_09_151234_create_translations_table.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('translations')->insert(array_map(fn (array $row) => [
            ...$row,
            'en' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], [
            ['key' => 'file_dropzone', 'description' => 'Dosya yükleme sorusu — boş kutu metni', 'tr' => 'Dosya seçmek için tıklayın (PDF, DOCX, CSV, XLSX — maks. 5 MB)'],
            ['key' => 'file_type_invalid', 'description' => 'Dosya yükleme sorusu — desteklenmeyen format uyarısı', 'tr' => 'Sadece PDF, DOCX, CSV veya XLSX dosyaları yükleyebilirsiniz.'],
            ['key' => 'file_too_large', 'description' => 'Dosya yükleme sorusu — boyut aşımı uyarısı', 'tr' => 'Dosya boyutu 5 MB\'ı geçemez.'],
        ]));
    }

    public function down(): void
    {
        DB::table('translations')->whereIn('key', ['file_dropzone', 'file_type_invalid', 'file_too_large'])->delete();
    }
};
