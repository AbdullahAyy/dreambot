<?php

namespace App\Http\Controllers;

use App\Support\FileStorage;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Yerel `uploads` diski için süreli, imzalı indirme (S3/R2'de bunun yerine
 * presigned URL kullanılır; bkz. FileStorage::temporaryDownloadUrl).
 * Yetki kontrolü URL üretilirken yapılır; burada yalnızca imza ve süre
 * doğrulanır (`signed` middleware'i). `path` imzanın parçası olduğu için
 * değiştirilemez.
 */
class SignedUploadDownloadController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $path = (string) $request->query('path');
        $disk = FileStorage::uploads();

        abort_if($path === '' || str_contains($path, '..'), 404);
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, (string) $request->query('name', 'dosya'), [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
