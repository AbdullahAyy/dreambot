<?php

use App\Console\Commands\ChargeDueSubscriptions;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Vadesi gelen abonelikleri saklı kartla otomatik tahsil eder — bkz.
// App\Console\Commands\ChargeDueSubscriptions. Sunucuda
// `* * * * * php artisan schedule:run` cron'unun kurulu olması gerekir.
Schedule::command(ChargeDueSubscriptions::class)->dailyAt('03:00');
