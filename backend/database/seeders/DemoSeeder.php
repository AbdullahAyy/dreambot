<?php

namespace Database\Seeders;

use App\Models\Bot;
use App\Models\ChatSession;
use App\Models\ChatSessionEvent;
use App\Models\Client;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionFlow;
use App\Models\SiteVisit;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Yerel geliştirme için anlamlı bir demo veri seti:
 * 1 superadmin, 2 müşteri (onboarding'i tamamlanmış, aktif abonelikli),
 * her müşteri için paketler + bir bot + yayınlanmış soru akışı, son 30 güne
 * yayılmış site ziyaretleri, tamamlanan/yarım kalan/açık oturumlar ve
 * farklı e-posta durumlarında teklifler.
 *
 * Tüm hesapların şifresi "password". Yalnızca yerel ortam içindir —
 * production'da çalıştırılması engellenir.
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder production ortamında çalıştırılamaz.');
        }

        $plans = $this->seedPlans();

        // 2FA'sız: ilk girişte 2FA kurulumuna yönlendirilir (gerçek akış).
        User::factory()->superadmin()->withoutTwoFactor()->create([
            'name' => 'Süperadmin',
            'email' => 'superadmin@ornek.test',
        ]);

        foreach ($this->clientDefinitions() as $index => $definition) {
            $client = Client::factory()->create($definition['client']);

            User::factory()->forClient($client)->create([
                'name' => $definition['client']['company_name'].' Yetkilisi',
                'email' => 'musteri'.($index + 1).'@ornek.test',
            ]);

            foreach ($definition['packages'] as $package) {
                $client->packages()->create($package);
            }

            $plan = $plans[$definition['plan']];
            Subscription::factory()->for($client)->withCard()->create([
                'plan' => $plan->slug,
                'plan_id' => $plan->id,
                'price' => $plan->monthly_price,
                'current_period_starts_at' => now()->subDays(10),
                'current_period_ends_at' => now()->addDays(20),
            ]);

            $bot = Bot::factory()->for($client)->create([
                'name' => $definition['bot_name'],
                'domain' => null, // yerelde her origin'den denenebilsin
            ]);

            $flow = QuestionFlow::factory()->for($bot)->create();
            $questions = collect($definition['questions'])->map(
                fn (array $question, int $order) => Question::create([
                    'flow_id' => $flow->id,
                    'order' => $order + 1,
                    ...$question,
                ])
            );

            $this->seedTraffic($bot, $flow, $questions->all());
        }

        $this->command?->info('Demo hesapları (şifre: '.self::PASSWORD.'): superadmin@ornek.test, musteri1@ornek.test, musteri2@ornek.test');
    }

    /**
     * @return array<string, Plan>
     */
    private function seedPlans(): array
    {
        $definitions = [
            'baslangic' => ['name' => 'Başlangıç', 'monthly_price' => 490, 'yearly_price' => 4900, 'sort_order' => 1],
            'profesyonel' => ['name' => 'Profesyonel', 'monthly_price' => 990, 'yearly_price' => 9900, 'sort_order' => 2],
            'ajans' => ['name' => 'Ajans', 'monthly_price' => 2490, 'yearly_price' => 24900, 'sort_order' => 3],
        ];

        $plans = [];
        foreach ($definitions as $slug => $attributes) {
            $plans[$slug] = Plan::updateOrCreate(['slug' => $slug], [
                ...$attributes,
                'features' => ['AI destekli teklif', 'Sınırsız soru', 'E-posta ile teklif gönderimi'],
                'is_active' => true,
            ]);
        }

        return $plans;
    }

    /**
     * @param  array<int, Question>  $questions
     */
    private function seedTraffic(Bot $bot, QuestionFlow $flow, array $questions): void
    {
        // Son 30 güne yayılmış site ziyaretleri.
        for ($i = 0; $i < 40; $i++) {
            SiteVisit::factory()->for($bot)->create([
                'page_url' => 'https://ornek-site.test/'.fake()->randomElement(['', 'hizmetler', 'fiyatlar', 'iletisim']),
                'visited_at' => now()->subDays(random_int(0, 29))->subMinutes(random_int(0, 1440)),
            ]);
        }

        $emailStatuses = ['sent', 'sent', 'sent', 'sent', 'queued', 'failed'];

        // Tamamlanmış oturumlar + teklifler.
        foreach ($emailStatuses as $status) {
            $startedAt = now()->subDays(random_int(0, 29))->subMinutes(random_int(0, 600));
            $session = $this->createSession($bot, $flow, $startedAt, 'completed');
            $this->answerQuestions($session, $questions, count($questions), $startedAt);

            $session->offer()->create($this->offerAttributes($bot, $status, $startedAt));
        }

        // Yarım bırakılmış oturumlar.
        for ($i = 0; $i < 4; $i++) {
            $startedAt = now()->subDays(random_int(0, 29));
            $session = $this->createSession($bot, $flow, $startedAt, 'abandoned');
            $this->answerQuestions($session, $questions, random_int(1, count($questions) - 1), $startedAt);
            $this->event($session, 'abandoned', $startedAt->copy()->addMinutes(5));
        }

        // Şu an devam eden bir oturum.
        $session = $this->createSession($bot, $flow, now()->subMinutes(3), 'open');
        $this->answerQuestions($session, $questions, 1, now()->subMinutes(3));
    }

    private function createSession(Bot $bot, QuestionFlow $flow, Carbon $startedAt, string $status): ChatSession
    {
        $session = ChatSession::factory()->for($bot)->create([
            'flow_id' => $flow->id,
            'status' => $status,
            'started_at' => $startedAt,
            'completed_at' => $status === 'completed' ? $startedAt->copy()->addMinutes(4) : null,
        ]);

        $this->event($session, 'widget_opened', $startedAt);

        return $session;
    }

    /**
     * @param  array<int, Question>  $questions
     */
    private function answerQuestions(ChatSession $session, array $questions, int $count, Carbon $startedAt): void
    {
        foreach (array_slice($questions, 0, $count) as $i => $question) {
            $answeredAt = $startedAt->copy()->addSeconds(30 * ($i + 1));
            $this->event($session, 'question_viewed', $answeredAt->copy()->subSeconds(10), ['question_id' => $question->id]);

            $session->answers()->create([
                'question_id' => $question->id,
                'answer_value' => $this->sampleAnswer($question),
                'answered_at' => $answeredAt,
            ]);

            $this->event($session, 'question_answered', $answeredAt, ['question_id' => $question->id]);
            $session->update(['last_question_id' => $question->id]);
        }

        if ($session->status === 'completed') {
            $this->event($session, 'completed', $session->completed_at);
        }
    }

    private function sampleAnswer(Question $question): string
    {
        return match ($question->type) {
            'single_choice' => fake()->randomElement($question->options),
            'multi_choice' => implode(', ', fake()->randomElements($question->options, 2)),
            'email' => fake()->unique()->safeEmail(),
            default => fake()->randomElement([
                'Mümkünse ay sonuna kadar başlamak istiyoruz.',
                'Daha önce benzer bir hizmet aldık, memnun kalmadık.',
                'Fiyat konusunda esnek olabiliriz.',
            ]),
        };
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    private function event(ChatSession $session, string $type, Carbon $at, ?array $meta = null): void
    {
        ChatSessionEvent::factory()->for($session, 'chatSession')->create([
            'event_type' => $type,
            'meta' => $meta,
            'created_at' => $at,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function offerAttributes(Bot $bot, string $status, Carbon $startedAt): array
    {
        $package = $bot->client->packages()->inRandomOrder()->first();
        $body = '<p>Merhaba,</p><p>Paylaştığınız bilgilere göre sizin için <strong>'.e($package->name)
            .'</strong> paketini öneriyoruz. '.e($package->description).'</p><p>Sorularınız için bu e-postayı yanıtlayabilirsiniz.</p>';

        return [
            'ai_raw_response' => json_encode([
                'subject' => $bot->client->company_name.' — Size özel teklifiniz',
                'body_html' => $body,
                'price_range' => number_format((float) $package->price, 0, ',', '.').' ₺ ve üzeri',
                'recommended_package' => $package->name,
            ], JSON_UNESCAPED_UNICODE),
            'offer_html' => $body,
            'email_status' => $status,
            'sent_at' => $status === 'sent' ? $startedAt->copy()->addMinutes(5) : null,
            'error_message' => $status === 'failed' ? 'SMTP bağlantısı zaman aşımına uğradı (demo verisi).' : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function clientDefinitions(): array
    {
        return [
            [
                'plan' => 'profesyonel',
                'bot_name' => 'Lezzet Asistanı',
                'client' => [
                    'company_name' => 'Lezzet Catering',
                    'website_url' => 'https://lezzet-catering.test',
                    'sector' => 'Yiyecek & İçecek',
                    'description' => 'Kurumsal etkinlikler ve düğünler için catering hizmeti veren, 12 yıllık bir aile işletmesi.',
                    'ai_tone' => 'samimi',
                    'billing_type' => 'company',
                    'legal_name' => 'Lezzet Catering Gıda Ltd. Şti.',
                    'tax_number' => '1234567890',
                    'tax_office' => 'Kadıköy',
                    'billing_address' => 'Örnek Mah. Demo Sok. No: 1',
                    'billing_city' => 'İstanbul',
                    'billing_district' => 'Kadıköy',
                    'billing_postal_code' => '34710',
                    'billing_phone' => '+905320000001',
                ],
                'packages' => [
                    ['name' => 'Kahve Molası', 'price' => 150, 'price_type' => 'starting_from', 'description' => 'Kişi başı ikram paketi: kahve, çay, kurabiye.', 'features' => ['Servis personeli', 'Sunum ekipmanı'], 'delivery_time' => '2 gün önceden', 'target_audience' => 'Toplantı ve seminerler'],
                    ['name' => 'Kokteyl', 'price' => 450, 'price_type' => 'starting_from', 'description' => 'Kişi başı 8 çeşit soğuk/sıcak kokteyl menüsü.', 'features' => ['Garson', 'Bar hizmeti', 'Masa düzeni'], 'delivery_time' => '1 hafta önceden', 'target_audience' => 'Lansman ve kutlamalar'],
                    ['name' => 'Düğün Menüsü', 'price' => 900, 'price_type' => 'starting_from', 'description' => 'Kişi başı 4 aşamalı tam menü.', 'features' => ['Tadım', 'Servis ekibi', 'Pasta'], 'delivery_time' => '1 ay önceden', 'target_audience' => 'Düğün ve nişanlar'],
                ],
                'questions' => [
                    ['question_text' => 'Nasıl bir etkinlik planlıyorsunuz?', 'type' => 'single_choice', 'options' => ['Toplantı', 'Lansman / kokteyl', 'Düğün / nişan', 'Diğer']],
                    ['question_text' => 'Yaklaşık kaç kişi katılacak?', 'type' => 'single_choice', 'options' => ['50\'den az', '50-150', '150-300', '300+']],
                    ['question_text' => 'Hangi ek hizmetler ilginizi çeker?', 'type' => 'multi_choice', 'options' => ['Pasta', 'Bar hizmeti', 'Dekorasyon', 'Müzik']],
                    ['question_text' => 'Eklemek istediğiniz bir not var mı?', 'type' => 'text', 'options' => null],
                    ['question_text' => 'Teklifi göndereceğimiz e-posta adresiniz nedir?', 'type' => 'email', 'options' => null],
                ],
            ],
            [
                'plan' => 'ajans',
                'bot_name' => 'Piksel Teklif Botu',
                'client' => [
                    'company_name' => 'Piksel Dijital Ajans',
                    'website_url' => 'https://piksel-ajans.test',
                    'sector' => 'Dijital Pazarlama',
                    'description' => 'KOBİ\'lere web sitesi, sosyal medya yönetimi ve performans reklamcılığı hizmeti veren ajans.',
                    'ai_tone' => 'profesyonel',
                    'billing_type' => 'individual',
                    'legal_name' => 'Deniz Örnek',
                    'tax_number' => '10000000146',
                    'tax_office' => null,
                    'billing_address' => 'Deneme Cad. No: 42 D: 3',
                    'billing_city' => 'İzmir',
                    'billing_district' => 'Konak',
                    'billing_postal_code' => '35210',
                    'billing_phone' => '+905320000002',
                ],
                'packages' => [
                    ['name' => 'Kurumsal Web Sitesi', 'price' => 25000, 'price_type' => 'starting_from', 'description' => '5 sayfalık, mobil uyumlu kurumsal site.', 'features' => ['Tasarım', 'Kurulum', '2 revizyon'], 'delivery_time' => '3 hafta', 'target_audience' => 'KOBİ\'ler'],
                    ['name' => 'Sosyal Medya Yönetimi', 'price' => 12000, 'price_type' => 'fixed', 'description' => 'Aylık 12 gönderi, 2 platform.', 'features' => ['İçerik takvimi', 'Tasarım', 'Aylık rapor'], 'delivery_time' => 'Aylık', 'target_audience' => 'Yerel işletmeler'],
                    ['name' => 'Performans Reklamı', 'price' => 8000, 'price_type' => 'starting_from', 'description' => 'Google ve Meta reklam yönetimi (reklam bütçesi hariç).', 'features' => ['Kurulum', 'Optimizasyon', 'Haftalık rapor'], 'delivery_time' => '1 hafta', 'target_audience' => 'E-ticaret'],
                ],
                'questions' => [
                    ['question_text' => 'Hangi hizmetle ilgileniyorsunuz?', 'type' => 'single_choice', 'options' => ['Web sitesi', 'Sosyal medya', 'Reklam yönetimi']],
                    ['question_text' => 'Aylık bütçe aralığınız nedir?', 'type' => 'single_choice', 'options' => ['10.000₺ altı', '10.000 - 30.000₺', '30.000₺ ve üzeri']],
                    ['question_text' => 'Projeye ne zaman başlamak istersiniz?', 'type' => 'single_choice', 'options' => ['Hemen', '1 ay içinde', '3 ay içinde']],
                    ['question_text' => 'Eklemek istediğiniz bir not var mı?', 'type' => 'text', 'options' => null],
                    ['question_text' => 'Teklifi göndereceğimiz e-posta adresiniz nedir?', 'type' => 'email', 'options' => null],
                ],
            ],
        ];
    }
}
