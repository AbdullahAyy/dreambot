<?php

namespace Tests\Feature\Infrastructure;

use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Sentry\Event;
use Sentry\SentrySdk;
use Sentry\State\Scope;
use Tests\TestCase;

/**
 * Faz 2.7: hata kayıtlarında kiracı bağlamı (client_id, bot_id).
 */
class TenantContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Context::flush();
        SentrySdk::getCurrentHub()->configureScope(fn (Scope $scope) => $scope->clear());
    }

    /** @return array<string, string> */
    private function sentryTags(): array
    {
        $event = Event::createEvent();
        SentrySdk::getCurrentHub()->configureScope(function (Scope $scope) use (&$event): void {
            $event = $scope->applyToEvent($event);
        });

        return $event?->getTags() ?? [];
    }

    public function test_widget_api_request_tags_client_and_bot(): void
    {
        $bot = Bot::factory()->for(Client::factory())->create(['domain' => null]);

        $this->getJson("/api/v1/bots/{$bot->public_key}")->assertOk();

        $this->assertSame($bot->client_id, Context::get('client_id'));
        $this->assertSame($bot->id, Context::get('bot_id'));
        $this->assertSame(
            ['client_id' => (string) $bot->client_id, 'bot_id' => (string) $bot->id],
            $this->sentryTags(),
        );
    }

    public function test_panel_request_tags_the_users_client(): void
    {
        $client = Client::factory()->onboarded()->create();
        $user = User::factory()->forClient($client)->create();

        $this->actingAs($user)->get(route('panel.dashboard'))->assertOk();

        $this->assertSame(['client_id' => (string) $client->id], $this->sentryTags());
    }

    public function test_context_travels_to_queued_jobs_and_is_reapplied_to_sentry(): void
    {
        TenantContext::set(7, 42);
        $payload = Context::dehydrate();

        // Worker tarafı: temiz bir süreç gibi başla, sonra job bağlamını yükle.
        Context::flush();
        SentrySdk::getCurrentHub()->configureScope(fn (Scope $scope) => $scope->clear());
        $this->assertSame([], $this->sentryTags());

        Context::hydrate($payload);

        $this->assertSame(['client_id' => '7', 'bot_id' => '42'], $this->sentryTags());
    }

    public function test_sentry_is_disabled_without_a_dsn(): void
    {
        $this->assertEmpty(config('sentry.dsn'));
        $this->assertNull(SentrySdk::getCurrentHub()->getClient()?->getOptions()->getDsn());
    }
}
