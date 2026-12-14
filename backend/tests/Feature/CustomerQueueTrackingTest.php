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

class CustomerQueueTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_customer_queue_status_returns_accurate_position_serving_number_and_wait_estimate(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:15:00', SalonSetting::TIMEZONE));

        SalonSetting::create([
            'salon_name' => 'QueueKH Beauty Salon',
            'open_time' => '09:00:00',
            'close_time' => '20:00:00',
            'slot_interval_minutes' => 30,
            'max_concurrent_bookings' => 1,
            'cancellation_cutoff_minutes' => 60,
        ]);

        $service30 = Service::factory()->create(['duration_minutes' => 30]);
        $service45 = Service::factory()->create(['duration_minutes' => 45]);

        $customer1 = User::factory()->create(['name' => 'Private Customer One']);
        $customer2 = User::factory()->create(['name' => 'Private Customer Two']);
        $customer3 = User::factory()->create(['name' => 'Tracked Customer']);

        // Q1 is currently serving (started at 10:00, duration 30 min -> 15 min remaining at 10:15)
        Appointment::factory()->forService($service30)->create([
            'customer_id' => $customer1->id,
            'appointment_date' => '2026-12-11',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => AppointmentStatus::Serving,
            'queue_number' => 1,
            'checked_in_at' => Carbon::parse('2026-12-11 09:55:00', SalonSetting::TIMEZONE),
            'started_at' => Carbon::parse('2026-12-11 10:00:00', SalonSetting::TIMEZONE),
        ]);

        // Q2 is checked_in ahead of customer3 (duration 45 min)
        Appointment::factory()->forService($service45)->create([
            'customer_id' => $customer2->id,
            'appointment_date' => '2026-12-11',
            'start_time' => '10:30:00',
            'end_time' => '11:15:00',
            'status' => AppointmentStatus::CheckedIn,
            'queue_number' => 2,
            'checked_in_at' => Carbon::parse('2026-12-11 10:05:00', SalonSetting::TIMEZONE),
        ]);

        // Q3 is our tracked customer
        $tracked = Appointment::factory()->forService($service30)->create([
            'customer_id' => $customer3->id,
            'appointment_date' => '2026-12-11',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => AppointmentStatus::CheckedIn,
            'queue_number' => 3,
            'checked_in_at' => Carbon::parse('2026-12-11 10:10:00', SalonSetting::TIMEZONE),
        ]);

        Sanctum::actingAs($customer3);

        $response = $this->getJson('/api/queue/my-status');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.date', '2026-12-11')
            ->assertJsonPath('data.timezone', 'Asia/Phnom_Penh')
            ->assertJsonPath('data.currently_serving_number', 1)
            ->assertJsonPath('data.active_entry.queue_number', 3)
            ->assertJsonPath('data.active_entry.queue_status', 'waiting')
            ->assertJsonPath('data.active_entry.queue_position', 2)
            ->assertJsonPath('data.active_entry.people_ahead', 1)
            // 15 min remaining on Q1 + 45 min for Q2 = 60 min estimate
            ->assertJsonPath('data.active_entry.estimated_wait_minutes', 60)
            ->assertJsonPath('data.active_entry.appointment.id', $tracked->id);

        // Must never expose other customers' names or PII
        $response->assertDontSee('Private Customer One');
        $response->assertDontSee('Private Customer Two');

        // GET /api/appointments and GET /api/appointments/{id} also expose queue_position
        $this->getJson('/api/appointments?scope=upcoming')
            ->assertOk()
            ->assertJsonPath('data.0.id', $tracked->id)
            ->assertJsonPath('data.0.queue_position', 2);

        $this->getJson("/api/appointments/{$tracked->id}")
            ->assertOk()
            ->assertJsonPath('data.queue_position', 2);
    }

    public function test_customer_queue_status_handles_empty_pending_confirmed_serving_and_completed_states(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 09:00:00', SalonSetting::TIMEZONE));

        $customer = User::factory()->create();
        Sanctum::actingAs($customer);

        // No appointments today
        $this->getJson('/api/queue/my-status')
            ->assertOk()
            ->assertJsonPath('data.active_entry', null)
            ->assertJsonPath('data.confirmed_today', null)
            ->assertJsonPath('data.pending_today', null);

        // Pending appointment today
        $appt = Appointment::factory()->create([
            'customer_id' => $customer->id,
            'appointment_date' => '2026-12-11',
            'status' => AppointmentStatus::Pending,
        ]);

        $this->getJson('/api/queue/my-status')
            ->assertOk()
            ->assertJsonPath('data.active_entry', null)
            ->assertJsonPath('data.pending_today.id', $appt->id);

        // Confirmed appointment today (not yet checked in)
        $appt->update(['status' => AppointmentStatus::Confirmed]);
        $this->getJson('/api/queue/my-status')
            ->assertOk()
            ->assertJsonPath('data.active_entry', null)
            ->assertJsonPath('data.confirmed_today.id', $appt->id);

        // Serving
        $appt->update([
            'status' => AppointmentStatus::Serving,
            'queue_number' => 1,
            'checked_in_at' => now(),
            'started_at' => now(),
        ]);

        $this->getJson('/api/queue/my-status')
            ->assertOk()
            ->assertJsonPath('data.currently_serving_number', 1)
            ->assertJsonPath('data.active_entry.queue_status', 'serving')
            ->assertJsonPath('data.active_entry.estimated_wait_minutes', null);

        // Completed
        $appt->update([
            'status' => AppointmentStatus::Completed,
            'completed_at' => now(),
        ]);

        $this->getJson('/api/queue/my-status')
            ->assertOk()
            ->assertJsonPath('data.active_entry.queue_status', 'completed');
    }

    public function test_customer_queue_status_requires_customer_role(): void
    {
        $this->getJson('/api/queue/my-status')->assertStatus(401);

        Sanctum::actingAs(User::factory()->staff()->create());
        $this->getJson('/api/queue/my-status')->assertStatus(403);

        Sanctum::actingAs(User::factory()->owner()->create());
        $this->getJson('/api/queue/my-status')->assertStatus(403);
    }
}
