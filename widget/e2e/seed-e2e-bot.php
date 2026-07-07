<?php

/**
 * Playwright E2E testi için sabit public_key'li, tek kullanımlık bir bot
 * oluşturur (idempotent — önceki çalıştırmalardan kalan aynı ajans
 * cascadeOnDelete sayesinde tek satırla temizlenip yeniden kurulur).
 * `e2e/global-setup.mjs` tarafından `docker exec ... php artisan tinker`
 * ile çalıştırılır — Sail'in ayakta olması gerekir.
 */

use App\Models\Agency;
use App\Models\Bot;
use App\Models\Client;

$marker = 'e2e-widget-test@example.test';

Agency::where('email', $marker)->delete();

$agency = Agency::create(['name' => 'E2E Test Ajansı', 'email' => $marker]);
$client = Client::create(['agency_id' => $agency->id, 'company_name' => 'E2E Test Müşterisi']);

$bot = Bot::create([
    'client_id' => $client->id,
    'name' => 'E2E Test Bot',
    'public_key' => 'e2e-widget-test-bot-key',
    'domain' => null,
    'is_active' => true,
    'welcome_message' => 'Merhaba! Size özel bir teklif için birkaç soru soracağım.',
]);

$flow = $bot->questionFlows()->create(['version' => 1, 'is_active' => true]);

$flow->questions()->create([
    'order' => 1,
    'question_text' => 'Hangi hizmetle ilgileniyorsunuz?',
    'type' => 'single_choice',
    'options' => ['Web Sitesi', 'Danışmanlık'],
]);

$flow->questions()->create([
    'order' => 2,
    'question_text' => 'İlgilendiğiniz ek özellikler (varsa)?',
    'type' => 'multi_choice',
    'options' => ['SEO', 'E-ticaret'],
]);

$flow->questions()->create([
    'order' => 3,
    'question_text' => 'Eklemek istediğiniz bir not var mı?',
    'type' => 'text',
]);

echo $bot->public_key;
