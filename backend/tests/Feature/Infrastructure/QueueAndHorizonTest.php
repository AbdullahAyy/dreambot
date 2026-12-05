<?php

namespace Tests\Feature\Infrastructure;

use App\Jobs\ProcessOfferJob;
use App\Jobs\SendOfferEmailJob;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Faz 2.3: kuyruklar ai / mail / default olarak ayrıldı, Horizon paneli
 * yalnızca superadmin'e açık.
 */
class QueueAndHorizonTest extends TestCase
{
    use RefreshDatabase;

    public function test_offer_generation_runs_on_the_ai_queue(): void
    {
        Queue::fake();

        ProcessOfferJob::dispatch(1);

        Queue::assertPushedOn('ai', ProcessOfferJob::class);
    }

    public function test_offer_email_runs_on_the_mail_queue(): void
    {
        Queue::fake();

        SendOfferEmailJob::dispatch(1);

        Queue::assertPushedOn('mail', SendOfferEmailJob::class);
    }

    public function test_ai_timeouts_are_ordered_so_jobs_are_not_retried_mid_flight(): void
    {
        $httpTimeout = config('claude.timeout');
        $jobTimeout = (new ProcessOfferJob(1))->timeout;
        $workerTimeout = config('horizon.defaults.supervisor-ai.timeout');
        $retryAfter = config('queue.connections.redis.retry_after');

        $this->assertLessThan($jobTimeout, $httpTimeout);
        $this->assertLessThan($workerTimeout, $jobTimeout);
        $this->assertLessThan($retryAfter, $workerTimeout);
    }

    public function test_every_queue_has_a_horizon_supervisor(): void
    {
        $queues = collect(config('horizon.defaults'))->pluck('queue')->flatten()->all();

        $this->assertEqualsCanonicalizing(['ai', 'mail', 'default'], $queues);
    }

    public function test_only_superadmins_pass_the_horizon_gate(): void
    {
        $admin = User::factory()->superadmin()->create();
        $user = User::factory()->forClient(Client::factory()->onboarded()->create())->create();

        $this->assertTrue(Gate::forUser($admin)->allows('viewHorizon'));
        $this->assertFalse(Gate::forUser($user)->allows('viewHorizon'));
    }

    public function test_horizon_dashboard_access(): void
    {
        $admin = User::factory()->superadmin()->create();
        $adminWithout2fa = User::factory()->superadmin()->withoutTwoFactor()->create();
        $user = User::factory()->forClient(Client::factory()->onboarded()->create())->create();

        $this->get('/horizon')->assertRedirect(route('login'));
        $this->actingAs($user)->get('/horizon')->assertForbidden();
        $this->actingAs($adminWithout2fa)->get('/horizon')->assertRedirect(route('profile.edit'));
        $this->actingAs($admin)->get('/horizon')->assertOk();
    }
}
