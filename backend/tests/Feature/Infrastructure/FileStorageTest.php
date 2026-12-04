<?php

namespace Tests\Feature\Infrastructure;

use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\ChatSessionAnswer;
use App\Models\Client;
use App\Models\Question;
use App\Models\QuestionFlow;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Faz 2.4: özel dosyalar yetki kontrolünden sonra süreli, imzalı URL ile
 * indirilir; diskler env ile S3 uyumlu depolamaya (R2) geçirilebilir.
 */
class FileStorageTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: ChatSession, 2: ChatSessionAnswer} */
    private function sessionWithUploadedFile(): array
    {
        Storage::fake('local');
        Storage::disk('local')->put('chat-uploads/1/abc123.pdf', 'PDF-İÇERİK');

        $client = Client::factory()->onboarded()->create();
        $bot = Bot::factory()->for($client)->create();
        $user = User::factory()->forClient($client)->create();
        $flow = QuestionFlow::factory()->for($bot)->create();
        $question = Question::factory()->for($flow, 'flow')->create(['type' => 'file']);
        $session = ChatSession::factory()->for($bot)->completed()->create(['flow_id' => $flow->id]);
        $answer = $session->answers()->create([
            'question_id' => $question->id,
            'answer_value' => json_encode([
                'path' => 'chat-uploads/1/abc123.pdf',
                'original_name' => 'Teklif şartnamesi.pdf',
                'size' => 10,
            ]),
        ]);

        return [$user, $session, $answer];
    }

    public function test_owner_is_redirected_to_a_short_lived_signed_url_that_downloads_the_file(): void
    {
        [$user, $session, $answer] = $this->sessionWithUploadedFile();

        $response = $this->actingAs($user)
            ->get(route('panel.sessions.answers.download', [$session, $answer]))
            ->assertRedirect();

        $url = $response->headers->get('Location');
        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);

        $download = $this->get($url)->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Teklif', $download->headers->get('Content-Disposition'));
        $this->assertSame('PDF-İÇERİK', $download->streamedContent());
    }

    public function test_signed_url_expires(): void
    {
        [$user, $session, $answer] = $this->sessionWithUploadedFile();

        $url = $this->actingAs($user)
            ->get(route('panel.sessions.answers.download', [$session, $answer]))
            ->headers->get('Location');

        $this->travel(config('filesystems.download_ttl') + 1)->minutes();

        $this->get($url)->assertForbidden();
    }

    public function test_signed_url_path_cannot_be_tampered_with(): void
    {
        [$user, $session, $answer] = $this->sessionWithUploadedFile();
        Storage::disk('local')->put('chat-uploads/2/other-client.pdf', 'GİZLİ');

        $url = $this->actingAs($user)
            ->get(route('panel.sessions.answers.download', [$session, $answer]))
            ->headers->get('Location');

        $tampered = str_replace(urlencode('chat-uploads/1/abc123.pdf'), urlencode('chat-uploads/2/other-client.pdf'), $url);
        $this->assertNotSame($url, $tampered);

        $this->get($tampered)->assertForbidden();
    }

    public function test_other_clients_cannot_get_a_download_url(): void
    {
        [, $session, $answer] = $this->sessionWithUploadedFile();
        $stranger = User::factory()->forClient(Client::factory()->onboarded()->create())->create();

        $this->actingAs($stranger)
            ->get(route('panel.sessions.answers.download', [$session, $answer]))
            ->assertForbidden();
    }

    public function test_s3_uploads_disk_produces_a_presigned_url_with_the_original_filename(): void
    {
        config([
            'filesystems.uploads' => 's3',
            'filesystems.disks.s3' => [
                'driver' => 's3',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'region' => 'auto',
                'bucket' => 'dreambot-uploads',
                'endpoint' => 'https://hesap.r2.cloudflarestorage.com',
                'use_path_style_endpoint' => true,
            ],
        ]);
        Storage::forgetDisk('s3');

        // Presigned URL yerelde hesaplanır; ağ isteği yapılmaz.
        $url = FileStorage::temporaryDownloadUrl('chat-uploads/1/abc.pdf', 'Şartname.pdf', 5);

        $this->assertStringStartsWith('https://hesap.r2.cloudflarestorage.com/dreambot-uploads/chat-uploads/1/abc.pdf?', $url);
        // ~5 dk (AWS SDK süreyi gerçek saatten hesaplıyor; yavaş makinede birkaç saniye eksik çıkabilir).
        $this->assertMatchesRegularExpression('/X-Amz-Expires=(2[89]\d|300)&/', $url);
        $this->assertStringContainsString('X-Amz-Signature=', $url);
        $this->assertStringContainsString('response-content-disposition=attachment', $url);
    }

    public function test_media_files_use_the_configured_media_disk(): void
    {
        Storage::fake('s3-public');
        config(['filesystems.media' => 's3-public']);

        $user = User::factory()->forClient(Client::factory()->onboarded()->create())->create();
        FileStorage::media()->put('avatars/x.jpg', 'img');
        $user->forceFill(['avatar' => 'avatars/x.jpg'])->save();

        $this->assertSame(Storage::disk('s3-public')->url('avatars/x.jpg'), $user->fresh()->avatar_url);
    }

    public function test_migrate_command_copies_files_without_touching_the_source(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('s3');
        Storage::fake('s3-public');
        config(['filesystems.uploads' => 's3', 'filesystems.media' => 's3-public']);

        Storage::disk('local')->put('chat-uploads/1/a.pdf', 'A');
        Storage::disk('public')->put('avatars/b.jpg', 'B');
        Storage::disk('public')->put('mascots/c.png', 'C');
        Storage::disk('s3-public')->put('mascots/c.png', 'C'); // zaten taşınmış
        Storage::disk('local')->put('livewire-tmp/ignore.txt', 'X'); // kapsam dışı

        $this->artisan('files:migrate-to-cloud', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('s3')->assertMissing('chat-uploads/1/a.pdf');

        $this->artisan('files:migrate-to-cloud')->assertSuccessful();

        Storage::disk('s3')->assertExists('chat-uploads/1/a.pdf');
        Storage::disk('s3-public')->assertExists('avatars/b.jpg');
        Storage::disk('s3')->assertMissing('livewire-tmp/ignore.txt');
        Storage::disk('local')->assertExists('chat-uploads/1/a.pdf');
        Storage::disk('public')->assertExists('avatars/b.jpg');
    }

    public function test_migrate_command_can_copy_before_the_disks_are_switched(): void
    {
        Storage::fake('local');
        Storage::fake('s3');
        Storage::disk('local')->put('chat-uploads/1/a.pdf', 'A');

        $this->artisan('files:migrate-to-cloud', ['--uploads-to' => 's3'])->assertSuccessful();

        Storage::disk('s3')->assertExists('chat-uploads/1/a.pdf');
        $this->assertSame('local', FileStorage::uploadsDiskName());
    }

    public function test_migrate_command_refuses_when_disks_are_not_configured(): void
    {
        $this->artisan('files:migrate-to-cloud')
            ->expectsOutputToContain('kaynak ve hedef aynı disk')
            ->assertSuccessful();
    }
}
