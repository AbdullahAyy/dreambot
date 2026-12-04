<?php

use App\Console\Commands\ChargeDueSubscriptions;
use App\Console\Commands\ExpireCanceledSubscriptions;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Vadesi gelen abonelikleri saklı kartla otomatik tahsil eder — bkz.
// App\Console\Commands\ChargeDueSubscriptions. Sunucuda
// `* * * * * php artisan schedule:run` cron'unun kurulu olması gerekir.
// withoutOverlapping(): schedule:run her dakika tetiklenir; komut normal
// süresinden uzun sürerse (ör. iyzico yavaşsa) ya da elle bir daha
// çalıştırılırsa iki kopyanın aynı aboneliği eşzamanlı görüp iki kez tahsil
// etmesini engeller (bkz. ChargeDueSubscriptions'taki idempotency notu —
// bu, aynı riskin eşzamanlılık kaynaklı hâli).
Schedule::command(ChargeDueSubscriptions::class)->dailyAt('03:00')->withoutOverlapping();

// İptal edilmiş ve dönemi bitmiş abonelikleri `canceled` yapar, botları
// pasife çeker (yol-haritasi.md B1). Model tarafı da dönemi bitmiş iptali
// okuma anında pasif sayıyor; bu komut durumu ve botları kalıcı hale getirir.
Schedule::command(ExpireCanceledSubscriptions::class)->hourly()->withoutOverlapping();
