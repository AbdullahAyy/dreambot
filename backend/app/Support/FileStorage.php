<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Faz 2.4: uygulamanın dosya diskleri için tek giriş noktası
 * (bkz. config/filesystems.php → uploads / media).
 */
class FileStorage
{
    public static function uploadsDiskName(): string
    {
        return config('filesystems.uploads');
    }

    public static function mediaDiskName(): string
    {
        return config('filesystems.media');
    }

    /** Özel dosyalar (chat yüklemeleri). */
    public static function uploads(): Filesystem
    {
        return Storage::disk(self::uploadsDiskName());
    }

    /** Herkese açık görseller (avatar, maskot, site görselleri). */
    public static function media(): Filesystem
    {
        return Storage::disk(self::mediaDiskName());
    }

    /**
     * Özel bir dosya için süreli, imzalı indirme URL'si. Çağıran taraf
     * yetki kontrolünü ÖNCE yapmış olmalı — URL'yi elinde tutan herkes
     * süre dolana kadar dosyayı indirebilir.
     *
     * - S3/R2: presigned URL; dosya doğrudan bucket'tan iner, uygulama
     *   sunucusu üzerinden akmaz. Orijinal dosya adı Content-Disposition ile.
     * - Yerel disk: imzalı `uploads.download` route'u (aynı süre kuralı).
     */
    public static function temporaryDownloadUrl(string $path, string $downloadName, ?int $minutes = null): string
    {
        $expiresAt = now()->addMinutes($minutes ?? config('filesystems.download_ttl'));
        $disk = self::uploadsDiskName();

        if (config("filesystems.disks.{$disk}.driver") === 's3') {
            return self::uploads()->temporaryUrl($path, $expiresAt, [
                'ResponseContentDisposition' => HeaderUtils::makeDisposition(
                    HeaderUtils::DISPOSITION_ATTACHMENT,
                    $downloadName,
                    self::asciiFallback($downloadName),
                ),
            ]);
        }

        return URL::temporarySignedRoute('uploads.download', $expiresAt, [
            'path' => $path,
            'name' => $downloadName,
        ]);
    }

    private static function asciiFallback(string $name): string
    {
        $ascii = Str::ascii($name);

        return str_replace(['%', '/', '\\', '"'], '_', $ascii) ?: 'dosya';
    }
}
