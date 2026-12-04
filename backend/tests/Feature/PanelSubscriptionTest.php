<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_their_subscription_with_a_saved_card(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        Subscription::factory()->for($client)->withCard()->create();

        $response = $this->actingAs($user)->get(route('panel.subscription.show'));

        $response->assertOk();
        $response->assertSee('Ajans');
        $response->assertSee('4321');
        $response->assertSee('Aktif');
    }

    public function test_user_can_view_their_subscription_without_a_saved_card(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();
        Subscription::factory()->for($client)->create();

        $response = $this->actingAs($user)->get(route('panel.subscription.show'));

        $response->assertOk();
        $response->assertSee('Aktif');
        $response->assertSee('Henüz kayıtlı bir ödeme yöntemi yok.');
    }

    /**
     * Aktif aboneliği olmayan kullanıcı panele giremez, onboarding'in
     * abonelik adımına yönlendirilir (bkz. EnsureOnboardingComplete).
     */
    public function test_user_without_a_subscription_is_sent_to_checkout(): void
    {
        $client = Client::factory()->withBillingProfile()->create();
        $user = User::factory()->forClient($client)->create();

        $response = $this->actingAs($user)->get(route('panel.subscription.show'));

        $response->assertRedirect(route('panel.subscription.checkout'));
    }

    public function test_user_only_sees_their_own_clients_subscription(): void
    {
        $clientA = Client::factory()->withBillingProfile()->create();
        $clientB = Client::factory()->withBillingProfile()->create();
        $userA = User::factory()->forClient($clientA)->create();
        Subscription::factory()->for($clientA)->create();
        Subscription::factory()->for($clientB)->withCard()->create();

        $response = $this->actingAs($userA)->get(route('panel.subscription.show'));

        $response->assertOk();
        $response->assertDontSee('4321');
    }
}
