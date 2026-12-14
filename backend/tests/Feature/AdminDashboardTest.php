<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_owner_dashboard_aggregates_daily_appointments_and_queue_activity(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00', SalonSetting::TIMEZONE));

        $owner = User::factory()->owner()->create();
        User::factory()->staff()->count(2)->create(['is_active' => true]);
        User::factory()->staff()->inactive()->create();

        Service::factory()->count(3)->create(['is_active' => true]);
        Service::factory()->inactive()->create();

        // Today's appointments across statuses
        Appointment::factory()->create(['appointment_date' => '2026-12-11', 'status' => AppointmentStatus::Pending]);
        Appointment::factory()->create(['appointment_date' => '2026-12-11', 'status' => AppointmentStatus::Confirmed]);
        Appointment::factory()->create(['appointment_date' => '2026-12-11', 'status' => AppointmentStatus::CheckedIn, 'queue_number' => 2]);
        Appointment::factory()->create(['appointment_date' => '2026-12-11', 'status' => AppointmentStatus::Serving, 'queue_number' => 1]);
        Appointment::factory()->create(['appointment_date' => '2026-12-11', 'status' => AppointmentStatus::Completed, 'queue_number' => 3]);
        Appointment::factory()->create(['appointment_date' => '2026-12-11', 'status' => AppointmentStatus::Cancelled]);
        Appointment::factory()->create(['appointment_date' => '2026-12-11', 'status' => AppointmentStatus::NoShow]);

        // Tomorrow's pending appointment should count in all_pending_requests, not today's total
        Appointment::factory()->create(['appointment_date' => '2026-12-12', 'status' => AppointmentStatus::Pending]);

        Sanctum::actingAs($owner);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.date', '2026-12-11')
            ->assertJsonPath('data.timezone', 'Asia/Phnom_Penh')
            ->assertJsonPath('data.appointments.total', 7)
            ->assertJsonPath('data.appointments.pending', 1)
            ->assertJsonPath('data.appointments.confirmed', 1)
            ->assertJsonPath('data.appointments.checked_in', 1)
            ->assertJsonPath('data.appointments.serving', 1)
            ->assertJsonPath('data.appointments.completed', 1)
            ->assertJsonPath('data.appointments.cancelled', 1)
            ->assertJsonPath('data.appointments.no_show', 1)
            ->assertJsonPath('data.appointments.all_pending_requests', 2)
            ->assertJsonPath('data.queue_activity.currently_serving_count', 1)
            ->assertJsonPath('data.queue_activity.waiting_count', 1)
            ->assertJsonPath('data.queue_activity.currently_serving_numbers.0', 1)
            ->assertJsonPath('data.queue_activity.latest_queue_number', 3)
            ->assertJsonPath('data.queue_activity.completed_from_queue_count', 1)
            ->assertJsonPath('data.staff.active_count', 2)
            ->assertJsonPath('data.staff.inactive_count', 1);

        // Date filter works for another day
        $this->getJson('/api/admin/dashboard?date=2026-12-12')
            ->assertOk()
            ->assertJsonPath('data.appointments.total', 1)
            ->assertJsonPath('data.appointments.pending', 1);

        // Invalid date format returns 422
        $this->getJson('/api/admin/dashboard?date=12-12-2026')
            ->assertStatus(422);
    }

    public function test_owner_can_manage_staff_accounts_and_deactivation_revokes_tokens(): void
    {
        $owner = User::factory()->owner()->create();
        $customer = User::factory()->create();

        Sanctum::actingAs($owner);

        $created = $this->postJson('/api/admin/staff', [
            'name' => 'Vanna Stylist',
            'email' => 'vanna@queuekh.local',
            'phone' => '012888999',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $created->assertStatus(201)
            ->assertJsonPath('data.role', UserRole::Staff->value)
            ->assertJsonPath('data.is_active', true);

        $staffId = $created->json('data.id');
        $staffUser = User::findOrFail($staffId);
        $staffUser->createToken('staff_session');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->getJson('/api/admin/staff')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'vanna@queuekh.local');

        // Deactivate staff -> revokes Sanctum tokens
        $this->patchJson("/api/admin/staff/{$staffId}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Cannot toggle non-staff user via staff endpoint
        $this->patchJson("/api/admin/staff/{$customer->id}/status", ['is_active' => false])
            ->assertStatus(422);
    }

    public function test_owner_can_view_and_update_salon_settings_with_validation(): void
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);

        $this->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('data.open_time', '09:00')
            ->assertJsonPath('data.close_time', '20:00');

        // Invalid close_time before open_time -> 422
        $this->putJson('/api/admin/settings', [
            'salon_name' => 'QueueKH Studio',
            'open_time' => '18:00',
            'close_time' => '09:00',
            'slot_interval_minutes' => 30,
            'max_concurrent_bookings' => 2,
            'cancellation_cutoff_minutes' => 60,
        ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['close_time']]);

        $this->putJson('/api/admin/settings', [
            'salon_name' => 'QueueKH Phnom Penh Studio',
            'open_time' => '08:30',
            'close_time' => '21:00',
            'slot_interval_minutes' => 30,
            'max_concurrent_bookings' => 3,
            'cancellation_cutoff_minutes' => 45,
        ])->assertOk()
            ->assertJsonPath('data.salon_name', 'QueueKH Phnom Penh Studio')
            ->assertJsonPath('data.open_time', '08:30')
            ->assertJsonPath('data.close_time', '21:00')
            ->assertJsonPath('data.max_concurrent_bookings', 3)
            ->assertJsonPath('data.cancellation_cutoff_minutes', 45);
    }

    public function test_admin_endpoints_enforce_owner_only_authorization(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->create();

        $this->getJson('/api/admin/dashboard')->assertStatus(401);

        foreach ([$customer, $staff] as $unauthorizedUser) {
            Sanctum::actingAs($unauthorizedUser);
            $this->getJson('/api/admin/dashboard')->assertStatus(403);
            $this->getJson('/api/admin/staff')->assertStatus(403);
            $this->postJson('/api/admin/staff', [])->assertStatus(403);
            $this->getJson('/api/admin/settings')->assertStatus(403);
            $this->putJson('/api/admin/settings', [])->assertStatus(403);
        }
    }

    public function test_full_end_to_end_booking_queue_tracking_and_dashboard_lifecycle(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 08:30:00', SalonSetting::TIMEZONE));

        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->create();
        $service = Service::factory()->create(['name' => 'Facial Care', 'price' => 25, 'duration_minutes' => 60]);

        // 1. Customer books appointment for today at 10:00
        Sanctum::actingAs($customer);
        $booked = $this->postJson('/api/appointments', [
            'service_id' => $service->id,
            'appointment_date' => '2026-12-11',
            'start_time' => '10:00',
        ])->assertStatus(201);
        $appointmentId = $booked->json('data.id');

        // 2. Staff confirms and checks in customer
        Sanctum::actingAs($staff);
        $this->patchJson("/api/staff/appointments/{$appointmentId}/confirm")->assertOk();
        $this->patchJson("/api/staff/appointments/{$appointmentId}/check-in")
            ->assertOk()
            ->assertJsonPath('data.queue_number', 1);

        // 3. Customer tracks queue status -> sees Q1, position 1, 0 ahead, 0 min estimated wait
        Sanctum::actingAs($customer);
        $this->getJson('/api/queue/my-status')
            ->assertOk()
            ->assertJsonPath('data.active_entry.queue_number', 1)
            ->assertJsonPath('data.active_entry.queue_status', 'waiting')
            ->assertJsonPath('data.active_entry.queue_position', 1)
            ->assertJsonPath('data.active_entry.people_ahead', 0)
            ->assertJsonPath('data.active_entry.estimated_wait_minutes', 0);

        // 4. Staff calls next & completes appointment
        Sanctum::actingAs($staff);
        $this->postJson('/api/staff/queue/call-next')
            ->assertOk()
            ->assertJsonPath('data.id', $appointmentId)
            ->assertJsonPath('data.status', 'serving');

        $this->patchJson("/api/staff/queue/{$appointmentId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        // 5. Owner verifies backend-aggregated dashboard reflects completed visit
        Sanctum::actingAs($owner);
        $this->getJson('/api/admin/dashboard?date=2026-12-11')
            ->assertOk()
            ->assertJsonPath('data.appointments.total', 1)
            ->assertJsonPath('data.appointments.completed', 1)
            ->assertJsonPath('data.queue_activity.latest_queue_number', 1)
            ->assertJsonPath('data.queue_activity.completed_from_queue_count', 1);
    }
}
