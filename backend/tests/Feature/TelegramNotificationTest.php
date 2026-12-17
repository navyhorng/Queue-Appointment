<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Events\AppointmentStatusChanged;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TelegramNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const CHAT = 5100000000;

    private const SEND = 'https://api.telegram.org/botnotify-test/sendMessage';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-17 08:00:00');
        config([
            'queue.default' => 'database',
            'services.telegram.bot_token' => 'notify-test',
            'services.telegram.notifications_enabled' => true,
        ]);
        Http::preventStrayRequests();
    }

    public function test_confirmation_queues_an_encrypted_private_message_only_after_commit(): void
    {
        $this->fakeDelivery();
        $appointment = $this->booking();
        $appointment->update(['service_name_km_snapshot' => 'កាត់សក់ និងរៀបម៉ូដសក់']);
        Sanctum::actingAs(User::factory()->staff()->create());

        DB::beginTransaction();
        $this->patchJson("/api/staff/appointments/{$appointment->id}/confirm", ['chat_id' => 99])->assertOk();
        $this->assertDatabaseCount('jobs', 0);
        DB::commit();

        $this->assertDatabaseCount('jobs', 1);
        $payload = DB::table('jobs')->where('queue', 'telegram')->value('payload');
        $this->assertStringNotContainsString((string) self::CHAT, $payload);
        Http::assertNothingSent();
        $this->workOnce();

        Http::assertSentCount(1);
        $request = Http::recorded()->sole()[0];
        $this->assertSame(self::CHAT, $request['chat_id']);
        $this->assertTrue($request['protect_content']);
        $this->assertStringContainsString('ការណាត់ជួបរបស់អ្នកត្រូវបានបញ្ជាក់ហើយ។', $request['text']);
        $this->assertStringContainsString("ការណាត់ជួបលេខ {$appointment->id} · កាត់សក់ និងរៀបម៉ូដសក់", $request['text']);
        $this->assertStringContainsString('17/12/2026 10:00 (UTC+7)', $request['text']);
        $this->assertStringNotContainsString('Private', $request['text']);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_rollback_and_denied_or_invalid_transitions_cannot_queue_a_message(): void
    {
        $this->fakeDelivery();
        $appointment = $this->booking();
        $staff = User::factory()->staff()->create();
        DB::beginTransaction();
        app(AppointmentService::class)->confirm($appointment, $staff);
        DB::rollBack();

        $this->assertSame(AppointmentStatus::Pending, $appointment->refresh()->status);
        Sanctum::actingAs(User::factory()->create());
        $this->patchJson("/api/staff/appointments/{$appointment->id}/confirm")->assertForbidden();
        $this->patchJson("/api/appointments/{$appointment->id}/cancel")->assertForbidden();
        Sanctum::actingAs($staff);
        $this->patchJson("/api/staff/appointments/{$appointment->id}/reject", ['reason' => ['invalid']])->assertUnprocessable();
        $this->patchJson("/api/staff/appointments/{$appointment->id}/check-in")->assertConflict();
        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    #[TestWith(['staff', 'reject', 'ហាងមិនអាចទទួលសំណើកក់'])]
    #[TestWith(['staff', 'cancel', 'ត្រូវបានបោះបង់ហើយ'])]
    #[TestWith(['customer', 'cancel', 'ត្រូវបានបោះបង់ហើយ'])]
    public function test_rejection_and_cancellation_notify_only_the_customer_without_private_reasons(string $actor, string $action, string $notice): void
    {
        $this->fakeDelivery();
        $appointment = $this->booking();
        Sanctum::actingAs($actor === 'staff' ? User::factory()->owner()->create() : $appointment->customer);
        $prefix = $actor === 'staff' ? '/api/staff' : '/api';

        $this->patchJson("{$prefix}/appointments/{$appointment->id}/{$action}", ['reason' => 'Private note'])->assertOk();
        $this->workOnce();

        $request = Http::recorded()->sole()[0];
        $this->assertSame(self::CHAT, $request['chat_id']);
        $this->assertStringContainsString($notice, $request['text']);
        $this->assertStringNotContainsString('Private', $request['text']);
    }

    #[TestWith(['call-next'])]
    #[TestWith(['start'])]
    public function test_check_in_then_call_sends_one_ticket_and_one_turn_alert(string $action): void
    {
        $this->fakeDelivery();
        $appointment = $this->booking(AppointmentStatus::Confirmed);
        Sanctum::actingAs(User::factory()->staff()->create());

        $this->patchJson("/api/staff/appointments/{$appointment->id}/check-in")->assertOk();
        $this->workOnce();
        $this->assertStringContainsString('លេខរង់ចាំរបស់អ្នកគឺ 1', Http::recorded()->sole()[0]['text']);

        if ($action === 'call-next') {
            $this->postJson('/api/staff/queue/call-next')->assertOk();
        } else {
            $this->patchJson("/api/staff/queue/{$appointment->id}/start")->assertOk();
        }
        $this->workOnce();
        $this->assertStringContainsString('ដល់វេនរបស់អ្នកហើយ!', Http::recorded()->last()[0]['text']);
        $this->assertStringContainsString('លេខរង់ចាំ 1', Http::recorded()->last()[0]['text']);

        $this->postJson('/api/staff/queue/call-next')->assertConflict();
        $this->patchJson("/api/staff/queue/{$appointment->id}/complete")->assertOk();
        $this->assertDatabaseCount('jobs', 0);
        Http::assertSentCount(2);
    }

    public function test_customer_language_button_controls_later_notifications(): void
    {
        config([
            'services.telegram.webhook_secret' => 'test-secret',
            'services.telegram.mini_app_url' => 'https://salon.example/telegram',
        ]);
        Http::fake([
            self::SEND => Http::response(['ok' => true]),
            'https://api.telegram.org/botnotify-test/answerCallbackQuery' => Http::response(['ok' => true]),
        ]);
        $appointment = $this->booking();
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 55,
            'callback_query' => [
                'id' => 'language-tap', 'data' => 'language:en',
                'message' => ['chat' => ['id' => self::CHAT, 'type' => 'private']],
                'from' => ['id' => self::CHAT, 'is_bot' => false, 'language_code' => 'km'],
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])->assertOk();

        app(AppointmentService::class)->confirm($appointment, User::factory()->staff()->create());
        $this->workOnce();

        Http::assertSent(fn (Request $request) => $request->url() === self::SEND
            && $request['chat_id'] === self::CHAT && str_contains($request['text'], 'Your appointment is confirmed.'));
    }

    #[TestWith([['telegram_user_id' => null]])]
    #[TestWith([['telegram_user_id' => 888]])]
    #[TestWith([['is_active' => false]])]
    #[TestWith([['role' => UserRole::Owner]])]
    #[TestWith([['role' => UserRole::Staff]])]
    public function test_worker_skips_accounts_that_lost_authorization_or_changed_identity(array $changes): void
    {
        $this->fakeDelivery();
        $appointment = $this->booking();
        app(AppointmentService::class)->confirm($appointment, User::factory()->staff()->create());
        $this->assertDatabaseCount('jobs', 1);
        $appointment->customer->forceFill($changes)->save();

        $this->workOnce();

        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    public function test_unlinked_or_disabled_delivery_leaves_no_job_and_preserves_the_appointment(): void
    {
        $this->fakeDelivery();
        $service = app(AppointmentService::class);
        $staff = User::factory()->staff()->create();
        $service->confirm(Appointment::factory()->create(), $staff);
        $linked = $this->booking();
        config(['services.telegram.notifications_enabled' => false]);
        $service->confirm($linked, $staff);
        config(['services.telegram.notifications_enabled' => true, 'services.telegram.bot_token' => '']);
        $service->cancelByStaff($linked, $staff);

        $this->assertSame(AppointmentStatus::Cancelled, $linked->refresh()->status);
        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    public function test_only_the_latest_status_reaches_a_customer_if_cancelled_before_processing(): void
    {
        $this->fakeDelivery();
        $appointment = $this->booking();
        $staff = User::factory()->staff()->create();
        $service = app(AppointmentService::class);
        $service->confirm($appointment, $staff);
        $service->cancelByStaff($appointment, $staff);

        $this->workOnce();
        $this->workOnce();

        $this->assertStringContainsString('ត្រូវបានបោះបង់ហើយ', Http::recorded()->sole()[0]['text']);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_delayed_queue_call_does_not_send_an_old_turn_alert(): void
    {
        $this->fakeDelivery();
        $appointment = $this->booking(AppointmentStatus::Confirmed);
        Sanctum::actingAs(User::factory()->staff()->create());
        $this->patchJson("/api/staff/appointments/{$appointment->id}/check-in")->assertOk();
        $this->postJson('/api/staff/queue/call-next')->assertOk();
        $this->travel(6)->minutes();

        $this->workOnce();
        $this->workOnce();

        $this->assertDatabaseCount('jobs', 0);
        Http::assertNothingSent();
    }

    public function test_a_duplicate_job_does_not_repeat_a_successful_notification(): void
    {
        $this->fakeDelivery();
        $appointment = $this->booking();
        $confirmed = app(AppointmentService::class)->confirm($appointment, User::factory()->staff()->create());
        AppointmentStatusChanged::dispatchAfterCommit($confirmed);

        $this->workOnce();
        $this->workOnce();

        $this->assertDatabaseCount('jobs', 0);
        Http::assertSentCount(1);
    }

    #[TestWith([403, 'Forbidden: bot was blocked by the user'])]
    #[TestWith([400, 'Bad Request: chat not found'])]
    public function test_unavailable_chat_is_not_retried(int $code, string $description): void
    {
        Http::fake([self::SEND => Http::response(['ok' => false, 'description' => $description], $code)]);
        app(AppointmentService::class)->confirm($this->booking(), User::factory()->staff()->create());

        $this->workOnce();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        Http::assertSentCount(1);
    }

    public function test_rate_limited_job_waits_for_telegram_before_attempting_delivery_again(): void
    {
        Http::fake([self::SEND => Http::sequence()
            ->push(['ok' => false, 'parameters' => ['retry_after' => 17]], 429)
            ->push(['ok' => true])]);
        app(AppointmentService::class)->confirm($this->booking(), User::factory()->staff()->create());

        $this->workOnce();
        $this->assertDatabaseHas('jobs', ['available_at' => now()->timestamp + 17]);
        $this->travel(17)->seconds();
        $this->workOnce();

        $this->assertDatabaseCount('jobs', 0);
        Http::assertSentCount(2);
    }

    public function test_transient_telegram_failure_retries_without_changing_the_successful_staff_response(): void
    {
        Http::fake([self::SEND => Http::sequence()->pushStatus(502)->push(['ok' => true])]);
        $appointment = $this->booking();
        Sanctum::actingAs(User::factory()->staff()->create());

        $this->patchJson("/api/staff/appointments/{$appointment->id}/confirm")->assertOk()
            ->assertJsonPath('data.status', 'confirmed');
        $this->workOnce();
        $this->assertDatabaseHas('jobs', ['available_at' => now()->timestamp + 5]);
        $this->travel(5)->seconds();
        $this->workOnce();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->refresh()->status);
        Http::assertSentCount(2);
    }

    public function test_queue_outage_does_not_report_a_committed_confirmation_as_failed(): void
    {
        $this->fakeDelivery();
        config(['queue.default' => 'unavailable']);
        $appointment = $this->booking();
        Sanctum::actingAs(User::factory()->staff()->create());

        $this->patchJson("/api/staff/appointments/{$appointment->id}/confirm")->assertOk();

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->refresh()->status);
        Http::assertNothingSent();
    }

    private function fakeDelivery(): void
    {
        Http::fake([self::SEND => Http::response(['ok' => true])]);
    }

    private function booking(AppointmentStatus $status = AppointmentStatus::Pending): Appointment
    {
        $customer = User::factory()->create(['telegram_user_id' => self::CHAT]);

        return Appointment::factory()->for($customer, 'customer')->create([
            'appointment_date' => '2026-12-17', 'status' => $status, 'notes' => 'Private notes',
        ]);
    }

    private function workOnce(): void
    {
        $this->artisan('queue:work database --queue=telegram --once --sleep=0 --no-interaction')->assertSuccessful();
    }
}
