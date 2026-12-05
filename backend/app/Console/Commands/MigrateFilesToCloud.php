<?php

namespace App\Console\Commands;

use App\Support\FileStorage;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Faz 2.4: yerel disklerdeki mevcut dosyaları yapılandırılmış uploads/media
 * disklerine (R2) kopyalar. Kaynak dosyalara DOKUNMAZ (silmez, taşımaz) —
 * doğrulamadan sonra yerel kopyalar elle kaldırılır. Tekrar çalıştırmak
 * güvenlidir: hedefte aynı boyutta duran dosya atlanır.
 *
 * Veritabanında yalnızca göreli yollar tutulduğu için (ör. "avatars/x.jpg",
 * chat cevabındaki {"path": "chat-uploads/3/y.pdf"}) DB güncellemesi gerekmez;
 * .env'de UPLOADS_DISK / MEDIA_DISK değiştirilince yeni diskten okunur.
 */
class MigrateFilesToCloud extends Command
{
    protected $signature = 'files:migrate-to-cloud
        {--uploads-from=local : Özel dosyaların mevcut diski}
        {--media-from=public : Herkese açık görsellerin mevcut diski}
        {--uploads-to= : Hedef disk (varsayılan: UPLOADS_DISK)}
        {--media-to= : Hedef disk (varsayılan: MEDIA_DISK)}
        {--dry-run : Hiçbir şey kopyalamadan ne yapılacağını listele}';

    protected $description = 'Mevcut yüklenmiş dosyaları yapılandırılmış uploads/media disklerine (R2) kopyalar; kaynağı silmez';

    /** @var array<string, list<string>> */
    private const DIRECTORIES = [
        'uploads' => ['chat-uploads'],
        'media' => ['avatars', 'mascots', 'site'],
    ];

    public function handle(): int
    {
        $plan = [
            'uploads' => [(string) $this->option('uploads-from'), $this->option('uploads-to') ?: FileStorage::uploadsDiskName()],
            'media' => [(string) $this->option('media-from'), $this->option('media-to') ?: FileStorage::mediaDiskName()],
        ];

        $dryRun = (bool) $this->option('dry-run');
        $failed = 0;

        foreach ($plan as $kind => [$from, $to]) {
            if ($from === $to) {
                $this->warn("{$kind}: kaynak ve hedef aynı disk ({$from}), atlandı. Önce .env'de ".strtoupper($kind).'_DISK ayarlayın.');

                continue;
            }

            $this->info("{$kind}: {$from} → {$to}".($dryRun ? ' (dry-run)' : ''));
            $failed += $this->copyDirectories(Storage::disk($from), Storage::disk($to), self::DIRECTORIES[$kind], $dryRun);
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  list<string>  $directories
     * @return int başarısız dosya sayısı
     */
    private function copyDirectories(Filesystem $source, Filesystem $target, array $directories, bool $dryRun): int
    {
        $copied = $skipped = $failed = 0;

        foreach ($directories as $directory) {
            foreach ($source->allFiles($directory) as $path) {
                try {
                    if ($target->exists($path) && $target->size($path) === $source->size($path)) {
                        $skipped++;

                        continue;
                    }

                    if ($dryRun) {
                        $this->line("  kopyalanacak: {$path}");
                        $copied++;

                        continue;
                    }

                    $stream = $source->readStream($path);
                    $target->writeStream($path, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                    $copied++;
                } catch (Throwable $e) {
                    $failed++;
                    $this->error("  HATA {$path}: {$e->getMessage()}");
                }
            }
        }

        $this->line('  '.($dryRun ? 'kopyalanacak' : 'kopyalandı').": {$copied}, zaten var: {$skipped}, hata: {$failed}");

        return $failed;
    }
}
