<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Testler panel asset'lerinin (npm run build) derlenmiş olmasına
        // bağlı kalmasın — CI bu build'i backend job'ında çalıştırmıyor.
        $this->withoutVite();
    }
}
