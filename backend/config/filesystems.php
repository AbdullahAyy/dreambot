<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    | Faz 2.4 — uygulamanın kullandığı iki mantıksal disk (bkz. App\Support\FileStorage):
    | - uploads: ziyaretçilerin chat'te yüklediği dosyalar. ÖZEL; yalnızca
    |   yetki kontrolünden sonra üretilen süreli, imzalı URL ile indirilir.
    |   Yerelde `local`, production'da `s3` (Cloudflare R2, özel bucket).
    | - media: avatar, bot maskotu, favicon/logo gibi herkese açık görseller.
    |   Yerelde `public`, production'da `s3-public` (R2 public bucket/custom domain).
    */
    'uploads' => env('UPLOADS_DISK', 'local'),

    'media' => env('MEDIA_DISK', 'public'),

    // İmzalı indirme bağlantılarının geçerlilik süresi (dakika).
    'download_ttl' => (int) env('UPLOADS_DOWNLOAD_TTL', 5),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // S3 uyumlu özel bucket. Cloudflare R2 için:
        //   AWS_DEFAULT_REGION=auto
        //   AWS_ENDPOINT=https://<hesap-id>.r2.cloudflarestorage.com
        //   AWS_USE_PATH_STYLE_ENDPOINT=true
        // Yerelde Sail + MinIO için: AWS_ENDPOINT=http://minio:9000
        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'auto'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => (bool) env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => true,
            'report' => false,
        ],

        // Faz 2.5: yedekler için ayrı, özel bucket (BACKUP_DISKS=s3-backups).
        // Mümkünse ayrı, yalnızca bu bucket'a yazabilen bir API token'ı kullanın.
        's3-backups' => [
            'driver' => 's3',
            'key' => env('BACKUP_AWS_ACCESS_KEY_ID', env('AWS_ACCESS_KEY_ID')),
            'secret' => env('BACKUP_AWS_SECRET_ACCESS_KEY', env('AWS_SECRET_ACCESS_KEY')),
            'region' => env('AWS_DEFAULT_REGION', 'auto'),
            'bucket' => env('BACKUP_AWS_BUCKET'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => (bool) env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => true,
            'report' => false,
        ],

        // Herkese açık görseller için ayrı bucket. R2 nesne ACL'lerini
        // desteklemediğinden "public" olma bucket düzeyinde (r2.dev veya
        // custom domain) sağlanır; AWS_PUBLIC_URL o adres olmalı.
        's3-public' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'auto'),
            'bucket' => env('AWS_PUBLIC_BUCKET'),
            'url' => env('AWS_PUBLIC_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => (bool) env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => true,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
