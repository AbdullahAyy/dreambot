<?php

namespace Database\Seeders;

use App\Models\Bot;
use App\Models\Client;
use App\Models\Package;
use App\Models\Question;
use App\Models\QuestionFlow;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Geliştirme sırasında elle test için gerçekçi bir demo veri seti oluşturur:
     * 1 superadmin + birkaç demo kullanıcı (her biri kendi client+bot'u ile),
     * her bot için örnek bir soru akışı.
     */
    public function run(): void
    {
        User::factory()->superadmin()->create([
            'name' => 'Süperadmin',
            'email' => 'superadmin@ornek.test',
        ]);

        $clientsData = [
            ['company_name' => 'Lezzet Restoran', 'sector' => 'Restoran'],
            ['company_name' => 'Anahtar Emlak', 'sector' => 'Emlak'],
        ];

        foreach ($clientsData as $index => $data) {
            $client = Client::factory()->create($data);

            User::factory()->forClient($client)->create([
                'name' => $data['company_name'].' Kullanıcısı',
                'email' => 'musteri'.($index + 1).'@ornek.test',
            ]);

            Package::create([
                'client_id' => $client->id,
                'name' => 'Başlangıç',
                'price' => 5000,
                'price_type' => 'starting_from',
                'description' => 'Temel ihtiyaçlar için giriş seviyesi paket.',
                'features' => ['Temel kurulum', '1 revizyon'],
                'delivery_time' => '1 hafta',
                'target_audience' => 'Küçük işletmeler',
            ]);
            Package::create([
                'client_id' => $client->id,
                'name' => 'Profesyonel',
                'price' => 12000,
                'price_type' => 'fixed',
                'description' => 'Daha kapsamlı ihtiyaçlar için tam paket.',
                'features' => ['Gelişmiş kurulum', '3 revizyon', 'Öncelikli destek'],
                'delivery_time' => '2-3 hafta',
                'target_audience' => 'Büyüyen işletmeler',
            ]);

            $bot = Bot::factory()->for($client)->create([
                'name' => $data['company_name'].' Bot',
            ]);

            $flow = QuestionFlow::factory()->for($bot)->create();

            $questions = [
                [
                    'order' => 1,
                    'question_text' => 'Hangi hizmetle ilgileniyorsunuz?',
                    'type' => 'single_choice',
                    'options' => ['Paket A', 'Paket B', 'Paket C'],
                ],
                [
                    'order' => 2,
                    'question_text' => 'Bütçe aralığınız nedir?',
                    'type' => 'single_choice',
                    'options' => ['0 - 5.000₺', '5.000 - 15.000₺', '15.000₺ ve üzeri'],
                ],
                [
                    'order' => 3,
                    'question_text' => 'Eklemek istediğiniz bir not var mı?',
                    'type' => 'text',
                    'options' => null,
                ],
                [
                    'order' => 4,
                    'question_text' => 'Teklifi göndereceğimiz e-posta adresiniz nedir?',
                    'type' => 'email',
                    'options' => null,
                ],
            ];

            foreach ($questions as $question) {
                Question::create([
                    'flow_id' => $flow->id,
                    ...$question,
                ]);
            }
        }
    }
}
