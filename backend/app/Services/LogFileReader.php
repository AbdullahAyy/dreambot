<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * Superadmin "Hata Logları" ekranı için storage/logs/laravel*.log dosyalarını
 * parse eden servis — Sentry/Bugsnag gibi harici bir APM yerine, mevcut log
 * dosyalarını panelden okunabilir hale getiriyor (bkz. proje iyileştirme
 * backlog'u: "hata izleme yok" bulgusu).
 */
class LogFileReader
{
    // Çok büyük bir log dosyasının tamamını belleğe okumamak için sadece
    // dosyanın son N byte'ı okunuyor — bir hata ayıklama ekranı için pratikte
    // yeterli (en yeni girdiler zaten dosyanın sonunda).
    private const MAX_READ_BYTES = 5_000_000;

    private const HEADER_PATTERN = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] (\S+)\.(\w+): (.*)$/';

    /**
     * @return array<int, array{filename: string, size: int, modified: Carbon}>
     */
    public function listFiles(): array
    {
        $paths = glob(storage_path('logs/laravel*.log')) ?: [];

        $files = array_map(fn (string $path) => [
            'filename' => basename($path),
            'size' => filesize($path) ?: 0,
            'modified' => Carbon::createFromTimestamp(filemtime($path) ?: time()),
        ], $paths);

        usort($files, fn ($a, $b) => $b['modified']->timestamp <=> $a['modified']->timestamp);

        return $files;
    }

    /**
     * @return array<int, array{timestamp: Carbon, env: string, level: string, message: string, body: string}>
     */
    public function readEntries(string $filename, ?string $levelFilter = null): array
    {
        $path = storage_path('logs/'.basename($filename));

        if (! is_file($path)) {
            return [];
        }

        $entries = $this->parse($this->tail($path));

        if ($levelFilter) {
            $entries = array_values(array_filter(
                $entries,
                fn (array $entry) => strtoupper($entry['level']) === strtoupper($levelFilter),
            ));
        }

        // En yeni girdi en üstte.
        return array_reverse($entries);
    }

    public function clear(string $filename): void
    {
        $path = storage_path('logs/'.basename($filename));

        if (is_file($path)) {
            file_put_contents($path, '');
        }
    }

    private function tail(string $path): string
    {
        $size = filesize($path) ?: 0;

        if ($size <= self::MAX_READ_BYTES) {
            return file_get_contents($path) ?: '';
        }

        $handle = fopen($path, 'r');
        fseek($handle, -self::MAX_READ_BYTES, SEEK_END);
        // Okuma penceresinin başındaki yarım kalmış satırı atla ki ilk girdi
        // eksik/bozuk parse edilmesin.
        fgets($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content ?: '';
    }

    /**
     * @return array<int, array{timestamp: Carbon, env: string, level: string, message: string, body: string}>
     */
    private function parse(string $content): array
    {
        $lines = preg_split('/\r?\n/', $content) ?: [];
        $entries = [];
        $current = null;

        foreach ($lines as $line) {
            if (preg_match(self::HEADER_PATTERN, $line, $matches)) {
                if ($current) {
                    $entries[] = $current;
                }

                $current = [
                    'timestamp' => Carbon::createFromFormat('Y-m-d H:i:s', $matches[1]) ?: Carbon::now(),
                    'env' => $matches[2],
                    'level' => $matches[3],
                    'message' => $matches[4],
                    'body' => $line,
                ];
            } elseif ($current) {
                $current['body'] .= "\n".$line;
            }
        }

        if ($current) {
            $entries[] = $current;
        }

        return $entries;
    }
}
