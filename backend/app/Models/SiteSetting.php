<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Platform genelinde tek satırlık marka/SEO ayarları (site adı, favicon,
 * logo, meta title/description, OG görseli). Her sayfada (layout'lar +
 * pazarlama sayfası) okunduğu için `current()` sonucu kalıcı cache'lenir —
 * `update()`'te cache bozulur (bkz. Superadmin\SiteSettingController).
 */
#[Fillable(['site_name', 'meta_title', 'meta_description', 'favicon', 'logo', 'og_image'])]
class SiteSetting extends Model
{
    private const CACHE_KEY = 'site_settings:current';

    /**
     * Ham model örneğini değil, `getAttributes()` çıktısını (düz skaler
     * dizi) cache'leriz: Eloquent modellerinin protected alanları PHP
     * serialize()'da NUL byte içeren anahtarlarla (`\0*\0connection`)
     * saklanır — `cache` tablosunun utf8mb4 `mediumtext` kolonu bunu
     * sessizce bozar ve unserialize() `__PHP_Incomplete_Class` döner.
     * Düz dizi bu sorunu tamamen ortadan kaldırır.
     */
    public static function current(): self
    {
        $attributes = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => self::query()->firstOrCreate([])->getAttributes()
        );

        return (new self)->newFromBuilder($attributes);
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    protected function faviconUrl(): Attribute
    {
        return Attribute::get(fn () => $this->favicon ? Storage::disk('public')->url($this->favicon) : null);
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo ? Storage::disk('public')->url($this->logo) : null);
    }

    protected function ogImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->og_image ? Storage::disk('public')->url($this->og_image) : null);
    }

    /**
     * `<title>` için: meta_title varsa o, yoksa site_name, o da yoksa
     * `config('app.name')` — hiçbiri ayarlanmamışsa mevcut davranış korunur.
     */
    public function displayTitle(): string
    {
        return $this->meta_title ?: ($this->site_name ?: config('app.name', 'Laravel'));
    }
}
