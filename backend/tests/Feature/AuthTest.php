<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_role_cannot_be_escalated(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Dara Sok',
            'email' => 'dara@example.com',
            'phone' => '012345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'owner',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.email', 'dara@example.com')
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['user' => ['id', 'name', 'email', 'phone', 'role', 'is_active'], 'token'],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'dara@example.com',
            'role' => UserRole::Customer->value,
        ]);
    }

    public function test_registration_validation_fails_with_standard_error_format(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => '123',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonStructure(['status', 'message', 'errors' => ['name', 'email', 'password']]);
    }

    public function test_active_user_can_login_and_fetch_profile_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'secret123',
            'role' => UserRole::Customer,
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'secret123',
        ]);

        $login->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.role', 'customer');

        $token = $login->json('data.token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.email', 'user@example.com');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'inactive@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'inactive@example.com',
            'password' => 'secret123',
        ])->assertStatus(403)
            ->assertJsonPath('status', false);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/user')
            ->assertStatus(401)
            ->assertJsonPath('status', false);
    }

    public function test_role_middleware_enforces_rbac(): void
    {
        Route::middleware(['auth:sanctum', 'role:owner'])->get('/api/_test/owner-only', fn () => response()->json(['ok' => true]));
        Route::middleware(['auth:sanctum', 'role:staff,owner'])->get('/api/_test/staff-area', fn () => response()->json(['ok' => true]));

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $staff = User::factory()->staff()->create();
        $owner = User::factory()->owner()->create();

        Sanctum::actingAs($customer);
        $this->getJson('/api/_test/owner-only')->assertStatus(403);
        $this->getJson('/api/_test/staff-area')->assertStatus(403);

        Sanctum::actingAs($staff);
        $this->getJson('/api/_test/owner-only')->assertStatus(403);
        $this->getJson('/api/_test/staff-area')->assertOk();

        Sanctum::actingAs($owner);
        $this->getJson('/api/_test/owner-only')->assertOk();
        $this->getJson('/api/_test/staff-area')->assertOk();
    }
}
