<?php

namespace Tests\Feature\Billing;

use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Iyzico\IyzicoClient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Iyzipay\Model\CheckoutForm;
use Mockery;
use Tests\TestCase;

/**
 * B8 (yol-haritasi.md Faz 1.4): subscription_payments.conversation_id
 * DB seviyesinde unique; aynı callback'in tekrar ya da eşzamanlı gelmesi
 * çift kayıt veya çift dönem uzatması üretmez.
 */
class PaymentIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private Subscription $subscription;

    private Plan $plan;

    private string $conversationId;

    protected function setUp(): void
    {
        parent::setUp();

        $client = Client::factory()->withBillingProfile()->create();
        $this->plan = Plan::factory()->create(['monthly_price' => 990]);
        $this->subscription = Subscription::factory()->for($client)->create([
            'status' => 'trialing',
            'current_period_starts_at' => null,
            'current_period_ends_at' => null,
        ]);
        $this->conversationId = "sub-{$this->subscription->id}-{$this->plan->id}-monthly-abc123";

        $result = new CheckoutForm;
        $result->setStatus('success');
        $result->setPaymentId('pay-1');
        $result->setCardToken('card-token');
        $result->setCardUserKey('card-user-key');
        $result->setCardAssociation('MASTER_CARD');
        $result->setLastFourDigits('4242');

        $iyzico = Mockery::mock(IyzicoClient::class);
        $iyzico->shouldReceive('retrieveCheckoutForm')->andReturn($result);
        $iyzico->shouldReceive('originalConversationIdFor')->andReturn($this->conversationId);
        $this->app->instance(IyzicoClient::class, $iyzico);
    }

    public function test_conversation_id_is_unique_at_database_level(): void
    {
        $attributes = [
            'subscription_id' => $this->subscription->id,
            'client_id' => $this->subscription->client_id,
            'amount' => 990,
            'status' => 'succeeded',
            'conversation_id' => 'renew-1-1700000000',
        ];
        SubscriptionPayment::create($attributes);

        $this->expectException(UniqueConstraintViolationException::class);
        SubscriptionPayment::create($attributes);
    }

    public function test_payments_without_conversation_id_do_not_collide(): void
    {
        foreach ([1, 2] as $i) {
            SubscriptionPayment::create([
                'subscription_id' => $this->subscription->id,
                'client_id' => $this->subscription->client_id,
                'amount' => 990,
                'status' => 'failed',
                'conversation_id' => null,
            ]);
        }

        $this->assertSame(2, SubscriptionPayment::whereNull('conversation_id')->count());
    }

    public function test_successful_callback_activates_subscription_once_even_if_replayed(): void
    {
        $this->post(route('subscription.callback'), ['token' => 'tok'])->assertOk();

        $subscription = $this->subscription->fresh();
        $this->assertSame('active', $subscription->status);
        $periodEnd = $subscription->current_period_ends_at;

        $this->travel(5)->days();
        $this->post(route('subscription.callback'), ['token' => 'tok'])->assertOk();

        $this->assertSame(1, SubscriptionPayment::where('conversation_id', $this->conversationId)->count());
        $this->assertTrue($periodEnd->equalTo($this->subscription->fresh()->current_period_ends_at));
    }

    /**
     * İki eşzamanlı callback ikisi de exists() kontrolünü geçerse:
     * rakip istek ödeme kaydını bizimkinden hemen önce yazmış gibi
     * simüle edilir. Bizim INSERT'imiz unique index'e takılmalı ve abonelik
     * güncellemesi transaction ile birlikte geri alınmalı.
     */
    public function test_concurrent_callback_is_rejected_by_the_unique_index(): void
    {
        $competingInserted = false;
        SubscriptionPayment::creating(function (SubscriptionPayment $payment) use (&$competingInserted) {
            if ($competingInserted) {
                return;
            }
            $competingInserted = true;

            DB::table('subscription_payments')->insert([
                'subscription_id' => $payment->subscription_id,
                'client_id' => $payment->client_id,
                'amount' => $payment->amount,
                'currency' => 'TRY',
                'status' => 'succeeded',
                'conversation_id' => $payment->conversation_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $this->post(route('subscription.callback'), ['token' => 'tok'])
            ->assertOk()
            ->assertSessionHas('status', 'Bu ödeme zaten işlendi.');

        // Bizim transaction'ımız geri alındı: abonelik bu istekte güncellenmedi.
        // (Simüle edilen rakip kayıt aynı bağlantıda yazıldığı için o da
        // rollback'e dahil oluyor. Gerçekte ayrı bir bağlantıdan commit
        // edilmiş olur, bu yüzden burada kayıt sayısı ölçülmüyor.)
        $this->assertSame('trialing', $this->subscription->fresh()->status);
        $this->assertNotSame('card-token', $this->subscription->fresh()->card_token);
    }
}
