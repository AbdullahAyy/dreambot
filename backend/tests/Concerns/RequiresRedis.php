<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Gerçek bir Redis sunucusuna ihtiyaç duyan testler için: bağlanılamazsa
 * test atlanır (ör. Docker'sız yerel ortam). CI'da Redis servis
 * container'ı olduğu için bu testler orada her zaman çalışır.
 */
trait RequiresRedis
{
    protected function requireRedis(): void
    {
        try {
            Redis::connection()->ping();
        } catch (Throwable $e) {
            // CI'da (REQUIRE_SERVICES=1) servis yoksa atlamak yerine kırmızı ver.
            if (getenv('REQUIRE_SERVICES')) {
                throw $e;
            }

            $this->markTestSkipped('Redis erişilemiyor: '.$e->getMessage());
        }
    }
}
