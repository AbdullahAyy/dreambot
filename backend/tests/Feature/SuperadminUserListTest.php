<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminUserListTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superadmin_cannot_access_user_list(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $this->actingAs($user)->get(route('superadmin.users.index'))->assertForbidden();
    }

    public function test_superadmin_sees_every_registered_user(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $clientA = Client::factory()->create(['company_name' => 'Ajans A']);
        $clientB = Client::factory()->create(['company_name' => 'Ajans B']);
        $userA = User::factory()->forClient($clientA)->create(['name' => 'Ayşe Yılmaz']);
        $userB = User::factory()->forClient($clientB)->create(['name' => 'Mehmet Demir']);

        $response = $this->actingAs($superadmin)->get(route('superadmin.users.index'));

        $response->assertOk()
            ->assertSee('Ayşe Yılmaz')
            ->assertSee('Mehmet Demir')
            ->assertSee('Ajans A')
            ->assertSee('Ajans B');
    }

    public function test_search_filters_by_name_or_email(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $client = Client::factory()->create();
        User::factory()->forClient($client)->create(['name' => 'Zeynep Kaya', 'email' => 'zeynep@ornek.test']);
        User::factory()->forClient($client)->create(['name' => 'Ali Veli', 'email' => 'ali@ornek.test']);

        $response = $this->actingAs($superadmin)->get(route('superadmin.users.index', ['q' => 'zeynep']));

        $response->assertOk()->assertSee('Zeynep Kaya')->assertDontSee('Ali Veli');
    }

    public function test_role_filter_shows_only_matching_role(): void
    {
        $superadmin = User::factory()->superadmin()->create(['name' => 'Baş Yönetici']);
        $client = Client::factory()->create();
        User::factory()->forClient($client)->create(['name' => 'Normal Kullanıcı']);

        $response = $this->actingAs($superadmin)->get(route('superadmin.users.index', ['role' => 'superadmin']));

        $response->assertOk()->assertSee('Baş Yönetici')->assertDontSee('Normal Kullanıcı');
    }

    public function test_non_superadmin_cannot_create_a_superadmin(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $this->actingAs($user)->post(route('superadmin.users.store'), [
            'name' => 'Sızma Denemesi',
            'email' => 'sizma@ornek.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'sizma@ornek.test']);
    }

    public function test_superadmin_can_create_a_new_superadmin(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->post(route('superadmin.users.store'), [
            'name' => 'Yeni Yönetici',
            'email' => 'yeni-yonetici@ornek.test',
            'password' => 'guclu-bir-sifre',
            'password_confirmation' => 'guclu-bir-sifre',
        ]);

        $response->assertRedirect(route('superadmin.users.index'));

        $newAdmin = User::where('email', 'yeni-yonetici@ornek.test')->first();
        $this->assertNotNull($newAdmin);
        $this->assertSame('superadmin', $newAdmin->role);
        $this->assertNull($newAdmin->client_id);
        $this->assertNotNull($newAdmin->email_verified_at);
        $this->assertNotNull($newAdmin->password_set_at);
    }

    public function test_superadmin_can_delete_another_superadmin(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $otherAdmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->delete(route('superadmin.users.destroy', $otherAdmin));

        $response->assertRedirect(route('superadmin.users.index'));
        $this->assertNull($otherAdmin->fresh());
    }

    public function test_superadmin_cannot_delete_themselves(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->delete(route('superadmin.users.destroy', $superadmin));

        $response->assertSessionHasErrors('user');
        $this->assertNotNull($superadmin->fresh());
    }

    public function test_superadmin_cannot_delete_a_regular_user_via_this_route(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $client = Client::factory()->create();
        $regularUser = User::factory()->forClient($client)->create();

        $response = $this->actingAs($superadmin)->delete(route('superadmin.users.destroy', $regularUser));

        $response->assertSessionHasErrors('user');
        $this->assertNotNull($regularUser->fresh());
    }

    public function test_non_superadmin_cannot_delete_a_superadmin(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();
        $targetAdmin = User::factory()->superadmin()->create();

        $this->actingAs($user)->delete(route('superadmin.users.destroy', $targetAdmin))->assertForbidden();

        $this->assertNotNull($targetAdmin->fresh());
    }
}
