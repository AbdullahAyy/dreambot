<?php

namespace Tests\Feature\Infrastructure;

use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Faz 2.9: CORS kısıtlaması, güvenlik header'ları ve rate limit'ler.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function bot(array $attributes = []): Bot
    {
        return Bot::factory()->for(Client::factory())->create(['domain' => 'musteri-sitesi.com', ...$attributes]);
    }

    /**
     * CORS kütüphanesi izin listesinde tek origin varsa header'a her zaman
     * onu yazar; tarayıcı eşleşmeyen origin'i reddeder. Önemli olan
     * istenen origin'in YANSITILMAMASI.
     */
    private function assertOriginNotAllowed($response, string $origin): void
    {
        $this->assertNotSame($origin, $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $response->headers->get('Access-Control-Allow-Origin'));
    }

    // --- CORS ---

    public function test_widget_cdn_origin_is_allowed(): void
    {
        $bot = $this->bot();
        $widgetOrigin = config('security.widget_origin');

        $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => $widgetOrigin])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', $widgetOrigin);
    }

    public function test_registered_bot_domain_is_allowed_with_or_without_www(): void
    {
        $bot = $this->bot();

        foreach (['https://musteri-sitesi.com', 'https://www.musteri-sitesi.com'] as $origin) {
            $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => $origin])
                ->assertHeader('Access-Control-Allow-Origin', $origin);
        }
    }

    public function test_unknown_origin_gets_no_cors_header(): void
    {
        $bot = $this->bot();

        $response = $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => 'https://kotu-site.example']);

        $this->assertOriginNotAllowed($response, 'https://kotu-site.example');
    }

    public function test_cors_preflight_for_a_registered_domain(): void
    {
        $this->bot();

        $this->call('OPTIONS', '/api/v1/track', server: [
            'HTTP_ORIGIN' => 'https://musteri-sitesi.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://musteri-sitesi.com')
            ->assertHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    }

    public function test_bot_domain_list_refreshes_when_a_bot_domain_changes(): void
    {
        $bot = $this->bot();
        $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => 'https://musteri-sitesi.com'])
            ->assertHeader('Access-Control-Allow-Origin');

        $bot->update(['domain' => 'yeni-site.com']);

        $old = $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => 'https://musteri-sitesi.com']);
        $this->assertOriginNotAllowed($old, 'https://musteri-sitesi.com');
        $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => 'https://yeni-site.com'])
            ->assertHeader('Access-Control-Allow-Origin', 'https://yeni-site.com');
    }

    public function test_banned_bot_domains_are_not_allowed(): void
    {
        $bot = $this->bot(['banned_at' => now()]);

        $response = $this->getJson("/api/v1/bots/{$bot->public_key}", ['Origin' => 'https://musteri-sitesi.com']);

        $this->assertOriginNotAllowed($response, 'https://musteri-sitesi.com');
    }

    public function test_web_routes_have_no_cors(): void
    {
        $response = $this->get('/login', ['Origin' => config('security.widget_origin')]);

        $this->assertFalse($response->headers->has('Access-Control-Allow-Origin'));
    }

    // --- Header'lar ---

    public function test_security_headers_are_set(): void
    {
        $response = $this->get('/login')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('script-src', $response->headers->get('Content-Security-Policy-Report-Only'));
        $this->assertFalse($response->headers->has('Strict-Transport-Security'), 'HSTS yalnızca HTTPS isteklerinde.');
    }

    public function test_hsts_on_https_requests(): void
    {
        $this->get('https://localhost/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_full_csp_can_be_enforced(): void
    {
        config(['security.csp.enforce_full' => true]);

        $response = $this->get('/login');

        $this->assertStringContainsString('script-src', $response->headers->get('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Content-Security-Policy-Report-Only'));
    }

    // --- Rate limit'ler ---

    public function test_auth_limiters_do_not_share_a_counter(): void
    {
        config(['security.rate_limits.login_per_ip' => 2]);

        for ($i = 0; $i < 2; $i++) {
            $this->post('/login', ['email' => "yok{$i}@ornek.test", 'password' => 'yanlis']);
        }
        $this->post('/login', ['email' => 'yok@ornek.test', 'password' => 'yanlis'])->assertStatus(429);

        // Eskiden isimsiz throttle aynı IP sayacını paylaştığı için bu da 429 olurdu.
        $this->post('/forgot-password', ['email' => 'yok@ornek.test'])->assertRedirect();
    }

    public function test_password_reset_link_requests_are_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/forgot-password', ['email' => "a{$i}@ornek.test"])->assertRedirect();
        }

        $this->post('/forgot-password', ['email' => 'b@ornek.test'])->assertStatus(429);
    }

    public function test_registration_is_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', ['name' => '', 'email' => 'gecersiz']);
        }

        $this->post('/register', ['name' => '', 'email' => 'gecersiz'])->assertStatus(429);
    }

    public function test_password_confirmation_is_limited(): void
    {
        $user = User::factory()->forClient(Client::factory()->onboarded()->create())->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->post('/confirm-password', ['password' => 'yanlis']);
        }

        $this->actingAs($user)->post('/confirm-password', ['password' => 'yanlis'])->assertStatus(429);
    }

    public function test_widget_limit_is_per_bot(): void
    {
        config(['security.rate_limits.widget_per_ip_and_bot' => 3]);
        $first = $this->bot(['domain' => null]);
        $second = $this->bot(['domain' => null]);

        for ($i = 0; $i < 3; $i++) {
            $this->getJson("/api/v1/bots/{$first->public_key}")->assertOk();
        }
        $this->getJson("/api/v1/bots/{$first->public_key}")->assertStatus(429);

        $this->getJson("/api/v1/bots/{$second->public_key}")->assertOk();
    }
}
