<?php

namespace Tests\Feature\Infrastructure;

use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\Client;
use App\Models\SiteSetting;
use App\Services\FunnelReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\RequiresRedis;
use Tests\TestCase;

/**
 * Faz 2.3: cache Redis'e taşındığında, model serileştirme sorununun
 * (bkz. SiteSettingTest / FunnelReportServiceTest'teki database driver
 * regresyonları) Redis driver'ında da ortaya çıkmadığını doğrular.
 */
class RedisCacheTest extends TestCase
{
    use RefreshDatabase, RequiresRedis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->requireRedis();
        $this->redisAvailable = true;
        config(['cache.default' => 'redis', 'cache.prefix' => 'dreambot-test-'.uniqid().'-']);
        Cache::forgetDriver('redis');
    }

    private bool $redisAvailable = false;

    protected function tearDown(): void
    {
        if ($this->redisAvailable) {
            Cache::store('redis')->flush();
        }

        parent::tearDown();
    }

    public function test_site_setting_survives_a_redis_cache_round_trip(): void
    {
        SiteSetting::forgetCache();

        $first = SiteSetting::current();
        $second = SiteSetting::current();

        $this->assertTrue($second->exists);
        $this->assertSame($first->id, $second->id);

        $second->update(['site_name' => 'Redis Cache Testi']);
        SiteSetting::forgetCache();
        $this->assertSame('Redis Cache Testi', SiteSetting::current()->site_name);
    }

    public function test_funnel_top_clients_survives_a_redis_cache_round_trip(): void
    {
        $client = Client::factory()->create(['company_name' => 'Redis Hesabı']);
        $bot = Bot::factory()->for($client)->create();
        ChatSession::factory()->for($bot)->create(['started_at' => Carbon::parse('2026-01-10')]);

        $reports = app(FunnelReportService::class);
        $from = Carbon::parse('2026-01-01');
        $to = Carbon::parse('2026-01-31');

        $first = $reports->topClients(5, $from, $to);
        $second = $reports->topClients(5, $from, $to);

        $this->assertSame($first->pluck('id')->all(), $second->pluck('id')->all());
        $found = $second->firstWhere('id', $client->id);
        $this->assertSame('Redis Hesabı', $found->company_name);
        $this->assertSame(1, $found->sessions_count);
        $this->assertTrue($found->exists);
    }
}
