<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TelegramAuthTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_KEY = 'queuekh-test-only';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.bot_token' => self::TEST_KEY]);
        $this->travelTo(now()->setDate(2026, 12, 14)->startOfDay());
    }

    public function test_new_customer_books_without_contact_details_and_keeps_history_after_browser_setup(): void
    {
        $login = $this->postJson('/api/auth/telegram', [
            'init_data' => $this->launch(),
            'role' => 'owner',
            'email' => 'ignore@example.com',
            'telegram_user_id' => 10,
        ])->assertCreated()
            ->assertJsonPath('data.user.name', 'សុខ Dara & Co')
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonPath('data.user.has_web_credentials', false)
            ->assertJsonMissingPath('data.user.telegram_user_id')
            ->assertJsonMissingPath('data.user.password');

        $id = $login->json('data.user.id');
        $this->assertDatabaseHas('users', [
            'id' => $id, 'telegram_user_id' => 5100000000,
            'email' => null, 'password' => null, 'phone' => null,
        ]);
        $this->withToken($login->json('data.token'));
        $this->getJson('/api/admin/dashboard')->assertForbidden();
        $this->getJson('/api/staff/queue')->assertForbidden();

        $booking = $this->postJson('/api/appointments', [
            'service_id' => Service::factory()->create()->id,
            'appointment_date' => '2026-12-15',
            'start_time' => '11:00',
        ])->assertCreated()->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.customer_id', $id)->assertJsonPath('data.customer.email', null);

        $credentials = ['email' => 'dara@example.com', 'password' => 'password123', 'password_confirmation' => 'password123'];
        $this->postJson('/api/user/web-credentials', $credentials)->assertOk()
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.has_web_credentials', true);
        $this->postJson('/api/user/web-credentials', $credentials)->assertConflict();
        $this->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();

        $web = $this->postJson('/api/login', $credentials)->assertOk()->assertJsonPath('data.user.id', $id);
        $this->withToken($web->json('data.token'))->getJson('/api/appointments')
            ->assertOk()->assertJsonPath('data.0.id', $booking->json('data.id'));
        $this->postJson('/api/user/web-credentials', $credentials)->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_existing_customer_links_only_after_password_check_and_returns_to_same_history(): void
    {
        $customer = User::factory()->create();
        $appointment = Appointment::factory()->create(['customer_id' => $customer->id]);
        $payload = ['init_data' => $this->launch(), 'email' => $customer->email];
        $this->postJson('/api/auth/telegram/link', $payload + ['password' => 'wrong'])
            ->assertUnauthorized()->assertJsonValidationErrors('email');
        $this->assertNull($customer->refresh()->telegram_user_id);

        $this->postJson('/api/auth/telegram/link', $payload + ['password' => 'password'])->assertOk()
            ->assertJsonPath('data.user.id', $customer->id)
            ->assertJsonPath('data.user.name', $customer->name);
        $this->assertSame(5100000000, $customer->refresh()->telegram_user_id);
        $this->travel(1)->second();
        $return = $this->postJson('/api/auth/telegram', ['init_data' => $this->launch()])
            ->assertOk()->assertJsonPath('data.user.id', $customer->id);
        $this->withToken($return->json('data.token'))->getJson('/api/appointments/'.$appointment->id)->assertOk();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_conflicting_links_and_email_leave_both_customers_unchanged(): void
    {
        $web = User::factory()->create();
        $login = $this->postJson('/api/auth/telegram', ['init_data' => $this->launch()])->assertCreated();
        $this->travel(1)->second();
        $credentials = ['email' => $web->email, 'password' => 'password'];
        $this->postJson('/api/auth/telegram/link', $credentials + ['init_data' => $this->launch()])->assertConflict();
        $this->withToken($login->json('data.token'))->postJson('/api/user/web-credentials',
            $credentials + ['password_confirmation' => 'password'])->assertConflict();

        $this->assertNull($web->refresh()->telegram_user_id);
        $this->assertDatabaseHas('users', ['telegram_user_id' => 5100000000, 'email' => null, 'password' => null]);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_customer_cannot_replace_an_existing_telegram_link(): void
    {
        $customer = User::factory()->create(['telegram_user_id' => 42]);
        $this->postJson('/api/auth/telegram/link', [
            'init_data' => $this->launch(), 'email' => $customer->email, 'password' => 'password',
        ])->assertConflict();
        $this->assertSame(42, $customer->refresh()->telegram_user_id);
    }

    #[TestWith([UserRole::Owner, true])]
    #[TestWith([UserRole::Staff, true])]
    #[TestWith([UserRole::Customer, false])]
    public function test_linking_is_forbidden_for_privileged_or_inactive_accounts(UserRole $role, bool $active): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => $active]);
        $this->postJson('/api/auth/telegram/link', [
            'init_data' => $this->launch(), 'email' => $user->email, 'password' => 'password',
        ])->assertForbidden();
        $this->assertNull($user->refresh()->telegram_user_id);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_telegram_session_cannot_follow_a_role_change_or_reauthenticate_a_disabled_account(): void
    {
        $login = $this->postJson('/api/auth/telegram', ['init_data' => $this->launch()])->assertCreated();
        $user = User::findOrFail($login->json('data.user.id'));
        $user->update(['role' => UserRole::Owner]);
        $this->withToken($login->json('data.token'))->getJson('/api/admin/dashboard')->assertForbidden();
        $hidden = Service::factory()->inactive()->create();
        $this->getJson('/api/services?include_inactive=1')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/services/'.$hidden->id)->assertNotFound();
        $user->update(['role' => UserRole::Customer, 'is_active' => false]);
        $this->travel(1)->second();
        $this->postJson('/api/auth/telegram', ['init_data' => $this->launch()])->assertForbidden();
    }

    public function test_launch_requires_fresh_signed_user_data_and_each_success_can_be_used_only_once(): void
    {
        $this->postJson('/api/auth/telegram', [])->assertUnprocessable()->assertJsonValidationErrors('init_data');
        $this->postJson('/api/auth/telegram/link', ['init_data' => $this->launch()])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $valid = $this->launch();
        foreach ([$valid.'&user=other', str_replace('Dara', 'Other', $valid), $this->launch(-301),
            $this->launch(60), $this->launch(0, '{}'), $this->launch(0, 'bad-json')] as $invalid) {
            $this->postJson('/api/auth/telegram', ['init_data' => $invalid])->assertUnauthorized();
        }
        $this->assertDatabaseCount('users', 0);
        $this->postJson('/api/auth/telegram', ['init_data' => $valid])->assertCreated();
        $this->postJson('/api/auth/telegram', ['init_data' => $valid])->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->postJson('/api/auth/telegram', ['init_data' => $valid])->assertTooManyRequests()->assertJsonPath('status', false);
    }

    public function test_missing_configuration_disables_telegram_only(): void
    {
        config(['services.telegram.bot_token' => '']);
        $this->postJson('/api/auth/telegram', ['init_data' => $this->launch()])->assertServiceUnavailable();
        $this->getJson('/api/services')->assertOk();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_credentials_require_recent_telegram_sign_in_and_a_confirmed_password(): void
    {
        $this->postJson('/api/user/web-credentials')->assertUnauthorized();
        $login = $this->postJson('/api/auth/telegram', ['init_data' => $this->launch()])->assertCreated();
        $this->withToken($login->json('data.token'))->postJson('/api/user/web-credentials', [
            'email' => 'invalid', 'password' => 'unconfirmed',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $this->travel(11)->minutes();
        $this->postJson('/api/user/web-credentials', [
            'email' => 'web@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertUnauthorized();
        $this->assertNull(User::sole()->email);
        $this->travel(50)->minutes();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    private function launch(int $offset = 0, ?string $user = null): string
    {
        $user ??= '{"id":5100000000,"first_name":"សុខ","last_name":"Dara & Co"}';
        $time = now()->timestamp + $offset;
        $key = hash_hmac('sha256', self::TEST_KEY, 'WebAppData', true);
        $hash = hash_hmac('sha256', "auth_date={$time}\nquery_id=test\nsignature=sample\nuser={$user}", $key);

        return http_build_query(['user' => $user, 'query_id' => 'test', 'auth_date' => $time, 'hash' => $hash, 'signature' => 'sample']);
    }
}
