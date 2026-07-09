<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Widget'ın sabit arayüz metinleri için TR/EN çeviri çiftleri — bkz.
 * 2026_07_09_151234_create_translations_table.php.
 */
#[Fillable(['key', 'description', 'tr', 'en'])]
class Translation extends Model
{
    private const CACHE_KEY = 'translations:all';

    /**
     * @return array<string, string> key => o dil için metin (en boşsa tr'ye düşer)
     */
    public static function map(string $locale): array
    {
        // Ham model değil, düz dizi cache'leniyor — bkz. SiteSetting::current()
        // üzerindeki NUL byte / __PHP_Incomplete_Class notu (aynı proje
        // içinde iki kez tekrarlanan bir hata sınıfı).
        $rows = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => self::query()->get(['key', 'tr', 'en'])->map(fn (self $t) => $t->getAttributes())->all(),
        );

        return collect($rows)->mapWithKeys(
            fn (array $row) => [$row['key'] => ($locale === 'en' && filled($row['en'])) ? $row['en'] : $row['tr']],
        )->all();
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
