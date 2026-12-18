<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentStatusChanged;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TelegramStaffNotificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const GROUP = -1001234567890;

    private const LOOKUP = 'https://api.telegram.org/botstaff-test/getChat';

    private const SEND = 'https://api.telegram.org/botstaff-test/sendMessage';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-18 08:00:00');
        config([
            'queue.default' => 'database',
            'services.telegram.bot_token' => 'staff-test',
            'services.telegram.mini_app_url' => 'https://salon.example/telegram',
            'services.telegram.notifications_enabled' => true,
            'services.telegram.staff_group_chat_id' => (string) self::GROUP,
            'services.telegram.staff_notifications_enabled' => true,
        ]);
        Http::preventStrayRequests();
    }

    public function test_browser_booking_alert_uses_the_snapshot_and_only_queues_after_commit(): void
    {
        $this->fakeDelivery();
        $customer = User::factory()->create(['name' => 'Private Customer', 'phone' => '012345678']);
        Sanctum::actingAs($customer);
        $service = Service::factory()->create(['name' => 'Haircut', 'duration_minutes' => 45, 'price' => 15]);

        DB::beginTransaction();
        $id = $this->postJson('/api/appointments', $this->booking($service) + [
            'chat_id' => -999, 'price' => 0, 'notes' => 'Private details',
        ])->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->assertDatabaseCount('jobs', 0);
        DB::commit();

        $this->assertDatabaseHas('appointments', ['id' => $id, 'customer_id' => $customer->id, 'status' => 'pending']);
        $this->assertDatabaseCount('jobs', 1);
        $payload = DB::table('jobs')->where('queue', 'telegram')->value('payload');
        $this->assertStringNotContainsString((string) self::GROUP, $payload);
        Http::assertNothingSent();
        $service->update(['name' => 'Updated haircut', 'price' => 50, 'duration_minutes' => 60]);
        $this->workOnce();

        Http::assertSentCount(2);
        $message = Http::recorded()->last()[0];
        $this->assertSame(self::GROUP, $message['chat_id']);
        $this->assertSame("New appointment request · Pending\n\nBooking #{$id} · Haircut\n19/12/2026 10:00 (UTC+7)\n45 min · $15.00", $message['text']);
        $this->assertTrue($message['protect_content']);
        $this->assertSame(['inline_keyboard' => [[[
            'text' => 'View appointments', 'url' => 'https://salon.example/staff/appointments',
        ]]]], $message['reply_markup']);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_customer_cancellation_alerts_the_group_and_linked_customer_separately(): void
    {
        $this->fakeDelivery();
        $customer = User::factory()->create(['telegram_user_id' => 5100000000]);
        $booking = Appointment::factory()->confirmed()->for($customer, 'customer')->create(['notes' => 'Private notes']);
        Sanctum::actingAs($customer);

        $this->patchJson("/api/appointments/{$booking->id}/cancel", ['reason' => 'Private reason'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseCount('jobs', 2);
        $this->workOnce();
        $this->workOnce();

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->url() === self::SEND
            && $request['chat_id'] === self::GROUP
            && str_contains($request['text'], 'Appointment cancelled by customer')
            && ! str_contains($request['text'], 'Private'));
        Http::assertSent(fn (Request $request) => $request->url() === self::SEND
            && $request['chat_id'] === 5100000000 && ! isset($request['reply_markup']));
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_linked_customer_booking_only_alerts_staff_even_when_private_notifications_are_disabled(): void
    {
        $this->fakeDelivery();
        config(['services.telegram.notifications_enabled' => false]);
        Sanctum::actingAs(User::factory()->create(['telegram_user_id' => 5100000000]));

        $this->postJson('/api/appointments', $this->booking())->assertCreated();
        $this->workOnce();

        Http::assertSentCount(2);
        $this->assertSame(self::GROUP, Http::recorded()->last()[0]['chat_id']);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_staff_alert_failure_does_not_delay_the_private_cancellation_or_change_the_booking(): void
    {
        Http::fake([
            self::LOOKUP => Http::response(['ok' => false], 503),
            self::SEND => Http::response(['ok' => true]),
        ]);
        $customer = User::factory()->create(['telegram_user_id' => 5100000000]);
        $booking = Appointment::factory()->for($customer, 'customer')->create();
        Sanctum::actingAs($customer);

        $this->patchJson("/api/appointments/{$booking->id}/cancel")->assertOk();
        $this->workOnce();
        $this->workOnce();

        $this->assertDatabaseHas('appointments', ['id' => $booking->id, 'status' => 'cancelled']);
        $this->assertDatabaseCount('jobs', 1);
        Http::assertSent(fn (Request $request) => $request->url() === self::SEND && $request['chat_id'] === 5100000000);
        Http::assertNotSent(fn (Request $request) => $request->url() === self::SEND && $request['chat_id'] === self::GROUP);
    }

    public function test_booking_before_immediate_customer_cancellation_only_delivers_the_cancellation(): void
    {
        $this->fakeDelivery();
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson('/api/appointments', $this->booking())->assertCreated()->json('data.id');

        $this->patchJson("/api/appointments/{$id}/cancel")->assertOk();
        $this->workOnce();
        $this->workOnce();

        Http::assertSentCount(2);
        $this->assertStringContainsString('Appointment cancelled by customer', Http::recorded()->last()[0]['text']);
    }

    public function test_staff_confirmation_and_owner_cancellation_do_not_alert_the_group(): void
    {
        $booking = Appointment::factory()->create();
        Sanctum::actingAs(User::factory()->staff()->create());

        $this->patchJson("/api/staff/appointments/{$booking->id}/confirm")->assertOk();
        Sanctum::actingAs(User::factory()->owner()->create());
        $this->patchJson("/api/staff/appointments/{$booking->id}/cancel", ['byCustomer' => true])->assertOk();

        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    public function test_rolled_back_forbidden_and_invalid_requests_do_not_schedule_alerts(): void
    {
        $request = $this->booking();
        $this->postJson('/api/appointments', $request)->assertUnauthorized();
        Sanctum::actingAs(User::factory()->staff()->create());
        $this->postJson('/api/appointments', $request)->assertForbidden();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/appointments', ['start_time' => 'bad'] + $request)->assertUnprocessable();

        DB::beginTransaction();
        $this->postJson('/api/appointments', $request)->assertCreated();
        $this->postJson('/api/appointments', $request)->assertConflict();
        DB::rollBack();

        $this->assertDatabaseCount('appointments', 0);
        $other = Appointment::factory()->create();
        $this->patchJson("/api/appointments/{$other->id}/cancel")->assertForbidden();
        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    #[TestWith(['staff_notifications_enabled', false])]
    #[TestWith(['staff_group_chat_id', '888'])]
    #[TestWith(['bot_token', ''])]
    #[TestWith(['mini_app_url', 'http://salon.example/telegram'])]
    public function test_disabled_or_invalid_config_keeps_booking_without_alerts(string $key, mixed $value): void
    {
        config(["services.telegram.{$key}" => $value]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/appointments', $this->booking())->assertCreated();

        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    #[TestWith(['staff_notifications_enabled', false])]
    #[TestWith(['staff_group_chat_id', '-666'])]
    public function test_pending_job_is_discarded_after_disabling_or_changing_the_group(string $key, mixed $value): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/appointments', $this->booking())->assertCreated();
        $this->assertDatabaseCount('jobs', 1);

        config(["services.telegram.{$key}" => $value]);
        $this->workOnce();

        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    public function test_two_jobs_for_the_same_booking_only_send_once(): void
    {
        $this->fakeDelivery();
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson('/api/appointments', $this->booking())->assertCreated()->json('data.id');
        AppointmentStatusChanged::dispatchAfterCommit(Appointment::findOrFail($id), byCustomer: true);
        $this->assertDatabaseCount('jobs', 2);

        $this->workOnce();
        $this->workOnce();

        Http::assertSentCount(2);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_worker_discards_old_pending_bookings_after_the_appointment_date(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/appointments', $this->booking())->assertCreated();
        $this->assertDatabaseCount('jobs', 1);

        $this->travel(2)->days();
        $this->workOnce();

        Http::assertNothingSent();
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_queue_failure_cannot_turn_a_saved_booking_into_an_api_error(): void
    {
        config(['queue.default' => 'unavailable']);
        Sanctum::actingAs(User::factory()->create());

        $id = $this->postJson('/api/appointments', $this->booking())->assertCreated()->json('data.id');

        $this->assertDatabaseHas('appointments', ['id' => $id, 'status' => AppointmentStatus::Pending->value]);
        Http::assertNothingSent();
    }

    public function test_worker_rechecks_group_privacy_and_respects_rate_limits_before_delivery(): void
    {
        Http::fake([
            self::LOOKUP => Http::sequence()
                ->push(['ok' => true, 'result' => ['username' => 'public'] + $this->group()])
                ->push(['ok' => true, 'result' => $this->group()])
                ->push(['ok' => true, 'result' => $this->group()]),
            self::SEND => Http::sequence()
                ->push(['ok' => false, 'parameters' => ['retry_after' => 17]], 429)
                ->push(['ok' => true]),
        ]);
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/appointments', $this->booking())->assertCreated();

        $this->workOnce();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('jobs', ['available_at' => now()->timestamp + 5]);
        $this->travel(5)->seconds();
        $this->workOnce();
        $this->assertDatabaseHas('jobs', ['available_at' => now()->timestamp + 17]);
        $this->travel(17)->seconds();
        $this->workOnce();

        Http::assertSentCount(5);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function booking(?Service $service = null): array
    {
        return [
            'service_id' => ($service ?? Service::factory()->create())->id,
            'appointment_date' => '2026-12-19',
            'start_time' => '10:00',
        ];
    }

    private function workOnce(): void
    {
        $this->artisan('queue:work database --queue=telegram --once --sleep=0 --no-interaction')->assertSuccessful();
    }

    private function group(): array
    {
        return ['id' => self::GROUP, 'type' => 'group', 'title' => 'Staff only'];
    }

    private function fakeDelivery(): void
    {
        Http::fake([
            self::LOOKUP => Http::response(['ok' => true, 'result' => $this->group()]),
            self::SEND => Http::response(['ok' => true]),
        ]);
    }
}
