<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_customer_can_book_appointment_and_snapshots_are_preserved_when_service_changes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00', SalonSetting::TIMEZONE));

        $customer = User::factory()->create();
        $service = Service::factory()->create([
            'name' => 'Signature Haircut',
            'name_km' => 'កាត់សក់',
            'price' => 15.00,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        Sanctum::actingAs($customer);

        $response = $this->postJson('/api/appointments', [
            'service_id' => $service->id,
            'service_name_km_snapshot' => 'Untrusted',
            'appointment_date' => '2026-12-09',
            'start_time' => '10:00',
            'notes' => 'Please trim bangs lightly.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.start_time', '10:00')
            ->assertJsonPath('data.end_time', '10:45')
            ->assertJsonPath('data.service_name', 'Signature Haircut')
            ->assertJsonPath('data.service_name_km', 'កាត់សក់')
            ->assertJsonPath('data.service_price_formatted', '15.00')
            ->assertJsonPath('data.service_duration_minutes', 45);

        $appointmentId = $response->json('data.id');

        // Owner later updates service price and duration
        $service->update([
            'name' => 'Premium Haircut',
            'name_km' => 'កាត់សក់បែបថ្មី',
            'price' => 30.00,
            'duration_minutes' => 60,
        ]);

        $this->getJson("/api/appointments/{$appointmentId}")
            ->assertOk()
            ->assertJsonPath('data.service_name', 'Signature Haircut')
            ->assertJsonPath('data.service_name_km', 'កាត់សក់')
            ->assertJsonPath('data.service_price_formatted', '15.00')
            ->assertJsonPath('data.service_duration_minutes', 45);
    }

    public function test_prevents_conflicting_bookings_and_allows_adjacent_or_reopened_slots(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00', SalonSetting::TIMEZONE));

        SalonSetting::create([
            'salon_name' => 'QueueKH Salon',
            'open_time' => '09:00:00',
            'close_time' => '20:00:00',
            'slot_interval_minutes' => 30,
            'max_concurrent_bookings' => 1,
            'cancellation_cutoff_minutes' => 60,
        ]);

        $service = Service::factory()->create(['duration_minutes' => 60]);
        $customerA = User::factory()->create();
        $customerB = User::factory()->create();

        Sanctum::actingAs($customerA);
        $first = $this->postJson('/api/appointments', [
            'service_id' => $service->id,
            'appointment_date' => '2026-12-09',
            'start_time' => '10:00',
        ]);
        $first->assertStatus(201);

        // Overlapping booking (10:30 - 11:30 overlaps 10:00 - 11:00) must fail with 409
        Sanctum::actingAs($customerB);
        $this->postJson('/api/appointments', [
            'service_id' => $service->id,
            'appointment_date' => '2026-12-09',
            'start_time' => '10:30',
        ])->assertStatus(409)
            ->assertJsonPath('status', false);

        // Adjacent non-overlapping booking (11:00 - 12:00) must succeed
        $this->postJson('/api/appointments', [
            'service_id' => $service->id,
            'appointment_date' => '2026-12-09',
            'start_time' => '11:00',
        ])->assertStatus(201);

        // Cancel first appointment -> 10:00 slot becomes available again
        Sanctum::actingAs($customerA);
        $this->patchJson("/api/appointments/{$first->json('data.id')}/cancel", [
            'reason' => 'Change of plans',
        ])->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        Sanctum::actingAs($customerB);
        $this->postJson('/api/appointments', [
            'service_id' => $service->id,
            'appointment_date' => '2026-12-09',
            'start_time' => '10:00',
        ])->assertStatus(201);
    }

    public function test_rejects_booking_inactive_service_past_time_and_invalid_schedule(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', SalonSetting::TIMEZONE));

        $customer = User::factory()->create();
        $inactive = Service::factory()->inactive()->create();
        $active = Service::factory()->create(['duration_minutes' => 60]);

        Sanctum::actingAs($customer);

        // Inactive service
        $this->postJson('/api/appointments', [
            'service_id' => $inactive->id,
            'appointment_date' => '2026-12-09',
            'start_time' => '10:00',
        ])->assertStatus(422);

        // Past time today
        $this->postJson('/api/appointments', [
            'service_id' => $active->id,
            'appointment_date' => '2026-12-08',
            'start_time' => '09:30',
        ])->assertStatus(422);

        // Outside operating hours (ends 20:30 > 20:00)
        $this->postJson('/api/appointments', [
            'service_id' => $active->id,
            'appointment_date' => '2026-12-09',
            'start_time' => '19:30',
        ])->assertStatus(422);

        // Misaligned interval (10:15 not aligned to 30-min interval)
        $this->postJson('/api/appointments', [
            'service_id' => $active->id,
            'appointment_date' => '2026-12-09',
            'start_time' => '10:15',
        ])->assertStatus(422);
    }

    public function test_customer_cannot_view_or_cancel_another_customers_appointment(): void
    {
        $customerA = User::factory()->create();
        $customerB = User::factory()->create();
        $appointment = Appointment::factory()->create(['customer_id' => $customerA->id]);

        Sanctum::actingAs($customerB);

        $this->getJson('/api/appointments')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson("/api/appointments/{$appointment->id}")
            ->assertStatus(403);

        $this->patchJson("/api/appointments/{$appointment->id}/cancel")
            ->assertStatus(403);
    }

    public function test_customer_cancellation_enforces_cutoff_window_and_status_rules(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:15:00', SalonSetting::TIMEZONE));

        SalonSetting::create([
            'salon_name' => 'QueueKH Salon',
            'open_time' => '09:00:00',
            'close_time' => '20:00:00',
            'slot_interval_minutes' => 30,
            'max_concurrent_bookings' => 1,
            'cancellation_cutoff_minutes' => 60,
        ]);

        $customer = User::factory()->create();
        Sanctum::actingAs($customer);

        // Starts at 10:00 -> only 45 mins away (< 60-min cutoff)
        $tooClose = Appointment::factory()->confirmed()->create([
            'customer_id' => $customer->id,
            'appointment_date' => '2026-12-08',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
        ]);

        $this->patchJson("/api/appointments/{$tooClose->id}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('status', false);

        // Checked-in appointment cannot be cancelled by customer even if future
        $checkedIn = Appointment::factory()->create([
            'customer_id' => $customer->id,
            'appointment_date' => '2026-12-09',
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => AppointmentStatus::CheckedIn,
        ]);

        $this->patchJson("/api/appointments/{$checkedIn->id}/cancel")
            ->assertStatus(409);
    }

    public function test_staff_and_owner_can_confirm_reject_and_cancel_with_transition_guards(): void
    {
        $staff = User::factory()->staff()->create();
        $owner = User::factory()->owner()->create();
        $customer = User::factory()->create();

        $pendingA = Appointment::factory()->create(['customer_id' => $customer->id, 'status' => AppointmentStatus::Pending]);
        $pendingB = Appointment::factory()->create(['customer_id' => $customer->id, 'status' => AppointmentStatus::Pending]);

        // Customer blocked from staff endpoints
        Sanctum::actingAs($customer);
        $this->getJson('/api/staff/appointments')->assertStatus(403);
        $this->patchJson("/api/staff/appointments/{$pendingA->id}/confirm")->assertStatus(403);

        // Staff lists pending & confirms pendingA
        Sanctum::actingAs($staff);
        $this->getJson('/api/staff/appointments?scope=pending')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->patchJson("/api/staff/appointments/{$pendingA->id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.handled_by', $staff->id);

        // Cannot reject an already confirmed appointment (409)
        $this->patchJson("/api/staff/appointments/{$pendingA->id}/reject", [
            'reason' => 'Too late',
        ])->assertStatus(409);

        // Owner rejects pendingB with reason
        Sanctum::actingAs($owner);
        $this->patchJson("/api/staff/appointments/{$pendingB->id}/reject", [
            'reason' => 'Stylist unavailable',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Stylist unavailable')
            ->assertJsonPath('data.handled_by', $owner->id);

        // Cannot confirm a rejected appointment (409)
        $this->patchJson("/api/staff/appointments/{$pendingB->id}/confirm")
            ->assertStatus(409);

        // Staff can cancel a confirmed appointment
        Sanctum::actingAs($staff);
        $this->patchJson("/api/staff/appointments/{$pendingA->id}/cancel", [
            'reason' => 'Customer called to cancel',
        ])->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancellation_reason', 'Customer called to cancel');
    }
}
