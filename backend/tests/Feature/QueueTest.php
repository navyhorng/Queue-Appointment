<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QueueTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_staff_can_check_in_todays_confirmed_appointments_with_sequential_queue_numbers(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:30:00', SalonSetting::TIMEZONE));

        $staff = User::factory()->staff()->create();
        $first = Appointment::factory()->confirmed()->create([
            'appointment_date' => '2026-12-08',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
        ]);
        $second = Appointment::factory()->confirmed()->create([
            'appointment_date' => '2026-12-08',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
        ]);

        Sanctum::actingAs($staff);

        $this->patchJson("/api/staff/appointments/{$first->id}/check-in")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'checked_in')
            ->assertJsonPath('data.queue_number', 1)
            ->assertJsonPath('data.queue_position', 1)
            ->assertJsonPath('data.handled_by', $staff->id);

        $this->patchJson("/api/staff/appointments/{$second->id}/check-in")
            ->assertOk()
            ->assertJsonPath('data.status', 'checked_in')
            ->assertJsonPath('data.queue_number', 2)
            ->assertJsonPath('data.queue_position', 2);

        $this->assertNotNull($first->fresh()->checked_in_at);
        $this->assertNotNull($second->fresh()->checked_in_at);
    }

    public function test_check_in_rejects_non_today_and_invalid_status_appointments(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:30:00', SalonSetting::TIMEZONE));

        $staff = User::factory()->staff()->create();
        $tomorrowConfirmed = Appointment::factory()->confirmed()->create([
            'appointment_date' => '2026-12-09',
        ]);
        $todayPending = Appointment::factory()->create([
            'appointment_date' => '2026-12-08',
            'status' => AppointmentStatus::Pending,
        ]);

        Sanctum::actingAs($staff);

        $this->patchJson("/api/staff/appointments/{$tomorrowConfirmed->id}/check-in")
            ->assertStatus(409)
            ->assertJsonPath('status', false);

        $this->patchJson("/api/staff/appointments/{$todayPending->id}/check-in")
            ->assertStatus(409)
            ->assertJsonPath('status', false);
    }

    public function test_daily_queue_returns_deterministic_order_and_call_next_advances_sequentially(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', SalonSetting::TIMEZONE));

        $staffA = User::factory()->staff()->create();
        $staffB = User::factory()->staff()->create();

        $apptA = Appointment::factory()->confirmed()->create(['appointment_date' => '2026-12-08', 'start_time' => '11:00:00', 'end_time' => '11:30:00']);
        $apptB = Appointment::factory()->confirmed()->create(['appointment_date' => '2026-12-08', 'start_time' => '10:30:00', 'end_time' => '11:00:00']);
        $apptC = Appointment::factory()->confirmed()->create(['appointment_date' => '2026-12-08', 'start_time' => '12:00:00', 'end_time' => '12:30:00']);

        // Other date should not appear in today's queue
        Appointment::factory()->confirmed()->create(['appointment_date' => '2026-12-09']);

        Sanctum::actingAs($staffA);

        // Check in apptA first (Q1), then apptB (Q2); apptC remains confirmed
        $this->patchJson("/api/staff/appointments/{$apptA->id}/check-in")->assertOk();
        $this->patchJson("/api/staff/appointments/{$apptB->id}/check-in")->assertOk();

        $this->getJson('/api/staff/queue')
            ->assertOk()
            ->assertJsonPath('data.date', '2026-12-08')
            ->assertJsonPath('data.summary.serving', 0)
            ->assertJsonPath('data.summary.waiting', 2)
            ->assertJsonPath('data.summary.confirmed_remaining', 1)
            ->assertJsonPath('data.waiting.0.id', $apptA->id)
            ->assertJsonPath('data.waiting.0.queue_number', 1)
            ->assertJsonPath('data.waiting.0.queue_position', 1)
            ->assertJsonPath('data.waiting.1.id', $apptB->id)
            ->assertJsonPath('data.waiting.1.queue_number', 2)
            ->assertJsonPath('data.waiting.1.queue_position', 2);

        // Staff A calls next -> gets Q1 (apptA)
        $this->postJson('/api/staff/queue/call-next')
            ->assertOk()
            ->assertJsonPath('data.id', $apptA->id)
            ->assertJsonPath('data.status', 'serving')
            ->assertJsonPath('data.handled_by', $staffA->id);

        // Waiting position recalculates: apptB is now position #1
        $this->getJson('/api/staff/queue')
            ->assertOk()
            ->assertJsonPath('data.summary.serving', 1)
            ->assertJsonPath('data.summary.waiting', 1)
            ->assertJsonPath('data.serving.0.id', $apptA->id)
            ->assertJsonPath('data.waiting.0.id', $apptB->id)
            ->assertJsonPath('data.waiting.0.queue_position', 1);

        // Staff B calls next -> gets Q2 (apptB), never duplicate Q1
        Sanctum::actingAs($staffB);
        $this->postJson('/api/staff/queue/call-next')
            ->assertOk()
            ->assertJsonPath('data.id', $apptB->id)
            ->assertJsonPath('data.status', 'serving')
            ->assertJsonPath('data.handled_by', $staffB->id);

        // Calling next when queue is empty returns 409
        $this->postJson('/api/staff/queue/call-next')
            ->assertStatus(409)
            ->assertJsonPath('status', false);
    }

    public function test_staff_can_start_complete_and_mark_no_show_with_transition_guards(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', SalonSetting::TIMEZONE));

        $staff = User::factory()->staff()->create();
        $appt1 = Appointment::factory()->confirmed()->create(['appointment_date' => '2026-12-08']);
        $appt2 = Appointment::factory()->confirmed()->create(['appointment_date' => '2026-12-08']);
        $appt3 = Appointment::factory()->confirmed()->create(['appointment_date' => '2026-12-08']);

        Sanctum::actingAs($staff);

        // Cannot start or complete before check-in
        $this->patchJson("/api/staff/queue/{$appt1->id}/start")->assertStatus(409);
        $this->patchJson("/api/staff/queue/{$appt1->id}/complete")->assertStatus(409);

        // Check in -> Start -> Complete happy path
        $this->patchJson("/api/staff/appointments/{$appt1->id}/check-in")->assertOk();
        $this->patchJson("/api/staff/queue/{$appt1->id}/complete")->assertStatus(409); // still checked_in, not serving

        $this->patchJson("/api/staff/queue/{$appt1->id}/start")
            ->assertOk()
            ->assertJsonPath('data.status', 'serving');

        // Cannot mark serving appointment as no-show
        $this->patchJson("/api/staff/queue/{$appt1->id}/no-show")->assertStatus(409);

        $this->patchJson("/api/staff/queue/{$appt1->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertNotNull($appt1->fresh()->completed_at);

        // No-show allowed from confirmed (appt2) and checked_in (appt3)
        $this->patchJson("/api/staff/queue/{$appt2->id}/no-show")
            ->assertOk()
            ->assertJsonPath('data.status', 'no_show');

        $this->patchJson("/api/staff/appointments/{$appt3->id}/check-in")->assertOk();
        $this->patchJson("/api/staff/queue/{$appt3->id}/no-show")
            ->assertOk()
            ->assertJsonPath('data.status', 'no_show');

        // Cannot transition out of terminal no_show or completed
        $this->patchJson("/api/staff/queue/{$appt1->id}/start")->assertStatus(409);
        $this->patchJson("/api/staff/queue/{$appt2->id}/no-show")->assertStatus(409);
    }

    public function test_queue_endpoints_enforce_authentication_and_staff_or_owner_rbac(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', SalonSetting::TIMEZONE));

        $customer = User::factory()->create();
        $owner = User::factory()->owner()->create();
        $appt = Appointment::factory()->confirmed()->create(['appointment_date' => '2026-12-08']);

        // Unauthenticated -> 401
        $this->getJson('/api/staff/queue')->assertStatus(401);
        $this->postJson('/api/staff/queue/call-next')->assertStatus(401);

        // Customer -> 403
        Sanctum::actingAs($customer);
        $this->getJson('/api/staff/queue')->assertStatus(403);
        $this->postJson('/api/staff/queue/call-next')->assertStatus(403);
        $this->patchJson("/api/staff/appointments/{$appt->id}/check-in")->assertStatus(403);
        $this->patchJson("/api/staff/queue/{$appt->id}/start")->assertStatus(403);
        $this->patchJson("/api/staff/queue/{$appt->id}/complete")->assertStatus(403);
        $this->patchJson("/api/staff/queue/{$appt->id}/no-show")->assertStatus(403);

        // Owner -> allowed
        Sanctum::actingAs($owner);
        $this->patchJson("/api/staff/appointments/{$appt->id}/check-in")->assertOk();
        $this->getJson('/api/staff/queue')
            ->assertOk()
            ->assertJsonPath('data.summary.waiting', 1);
    }
}
