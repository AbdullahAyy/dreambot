<?php

namespace Tests\Feature\Infrastructure;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\Config\Config;
use Symfony\Component\Process\ExecutableFinder;
use Tests\TestCase;
use ZipArchive;

/**
 * Faz 2.5: spatie/laravel-backup yapılandırması.
 */
class BackupTest extends TestCase
{
    use RefreshDatabase;

    private string $sourceDir;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('backup-target');
        $this->sourceDir = storage_path('framework/testing/backup-source');
        File::ensureDirectoryExists($this->sourceDir.'/chat-uploads/1');
        File::put($this->sourceDir.'/chat-uploads/1/a.pdf', 'PDF');
        $this->sourceDir = realpath($this->sourceDir);

        config([
            'backup.backup.destination.disks' => ['backup-target'],
            'backup.backup.source.files.include' => [$this->sourceDir],
            'backup.backup.source.files.exclude' => [],
            'backup.backup.source.files.relative_path' => $this->sourceDir,
            'backup.backup.password' => 'test-arsiv-sifresi',
        ]);
        // Paket yapılandırmayı boot'ta bir singleton'a okuyor; yeniden okusun.
        $this->app->forgetInstance(Config::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->sourceDir);

        parent::tearDown();
    }

    public function test_backup_jobs_are_scheduled_in_order(): void
    {
        $expressionFor = fn (string $command) => collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_ends_with((string) $event->command, ' '.$command))
            ?->expression;

        $this->assertSame('30 1 * * *', $expressionFor('backup:clean'));
        $this->assertSame('0 2 * * *', $expressionFor('backup:run'));
        $this->assertSame('0 9 * * *', $expressionFor('backup:monitor'));
    }

    public function test_file_backup_is_written_to_the_configured_disk_as_an_encrypted_zip(): void
    {
        $this->artisan('backup:run', ['--only-files' => true, '--disable-notifications' => true])
            ->assertSuccessful();

        $zipPath = $this->singleBackupPath();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);

        $index = $this->entryIndex($zip, fn (string $name) => $name === 'chat-uploads/1/a.pdf');
        $this->assertNotFalse($index, 'Yüklenen dosya yedekte göreli yoluyla bulunmalı.');
        $this->assertNotSame(ZipArchive::EM_NONE, $zip->statIndex($index)['encryption_method']);

        $zip->setPassword('test-arsiv-sifresi');
        $this->assertSame('PDF', $zip->getFromIndex($index));
        $zip->close();
    }

    public function test_database_backup_contains_a_dump(): void
    {
        if ((new ExecutableFinder)->find('mysqldump') === null) {
            if (getenv('REQUIRE_SERVICES')) {
                $this->fail('mysqldump bulunamadı.');
            }
            $this->markTestSkipped('mysqldump PATH üzerinde değil.');
        }

        $this->artisan('backup:run', ['--only-db' => true, '--disable-notifications' => true])
            ->assertSuccessful();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($this->singleBackupPath()) === true);
        $zip->setPassword('test-arsiv-sifresi');

        $index = $this->entryIndex($zip, fn (string $name) => str_starts_with($name, 'db-dumps/') && str_ends_with($name, '.sql'));
        $this->assertNotFalse($index, 'Yedekte db-dumps/*.sql bulunmalı.');
        $this->assertStringContainsString('CREATE TABLE', $zip->getFromIndex($index));
        $zip->close();
    }

    /** Windows'ta zip girdileri ters bölü ile yazılabiliyor; ayırıcıyı normalize et. */
    private function entryIndex(ZipArchive $zip, callable $matches): int|false
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if ($matches(str_replace('\\', '/', $zip->getNameIndex($i)))) {
                return $i;
            }
        }

        return false;
    }

    private function singleBackupPath(): string
    {
        $files = Storage::disk('backup-target')->allFiles(config('backup.backup.name'));
        $this->assertCount(1, $files);

        return Storage::disk('backup-target')->path($files[0]);
    }
}
