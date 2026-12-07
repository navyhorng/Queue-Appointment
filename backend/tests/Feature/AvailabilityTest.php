<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_returns_slots_within_operating_hours_and_respects_service_duration(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00', SalonSetting::TIMEZONE));

        SalonSetting::create([
            'salon_name' => 'QueueKH Salon',
            'open_time' => '09:00:00',
            'close_time' => '11:00:00',
            'slot_interval_minutes' => 30,
            'max_concurrent_bookings' => 1,
            'cancellation_cutoff_minutes' => 60,
        ]);

        $service = Service::factory()->create(['duration_minutes' => 60, 'is_active' => true]);

        $response = $this->getJson("/api/availability?service_id={$service->id}&date=2026-12-08");

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.timezone', 'Asia/Phnom_Penh')
            ->assertJsonCount(3, 'data.slots')
            ->assertJsonPath('data.slots.0.start_time', '09:00')
            ->assertJsonPath('data.slots.0.end_time', '10:00')
            ->assertJsonPath('data.slots.1.start_time', '09:30')
            ->assertJsonPath('data.slots.2.start_time', '10:00')
            ->assertJsonPath('data.slots.2.end_time', '11:00');
    }

    public function test_marks_past_and_booked_overlapping_slots_unavailable(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:30:00', SalonSetting::TIMEZONE));

        SalonSetting::create([
            'salon_name' => 'QueueKH Salon',
            'open_time' => '09:00:00',
            'close_time' => '12:00:00',
            'slot_interval_minutes' => 30,
            'max_concurrent_bookings' => 1,
            'cancellation_cutoff_minutes' => 60,
        ]);

        $service = Service::factory()->create(['duration_minutes' => 60, 'is_active' => true]);

        // Blocking appointment 10:30 - 11:30
        Appointment::factory()->forService($service)->create([
            'appointment_date' => '2026-12-08',
            'start_time' => '10:30:00',
            'end_time' => '11:30:00',
            'status' => AppointmentStatus::Confirmed,
        ]);

        // Cancelled appointment at 10:00 - 11:00 should NOT block
        Appointment::factory()->forService($service)->cancelled()->create([
            'appointment_date' => '2026-12-08',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ]);

        $response = $this->getJson("/api/availability?service_id={$service->id}&date=2026-12-08");
        $slots = collect($response->json('data.slots'))->keyBy('start_time');

        $response->assertOk();
        $this->assertFalse($slots['09:00']['available']);
        $this->assertSame('past', $slots['09:00']['reason']);
        $this->assertFalse($slots['09:30']['available']);
        $this->assertSame('past', $slots['09:30']['reason']);

        // 10:00-11:00 overlaps 10:30-11:30 -> full
        $this->assertFalse($slots['10:00']['available']);
        $this->assertSame('full', $slots['10:00']['reason']);

        // 10:30-11:30 overlaps -> full
        $this->assertFalse($slots['10:30']['available']);
        $this->assertSame('full', $slots['10:30']['reason']);

        // 11:00-12:00 overlaps 10:30-11:30 -> full
        $this->assertFalse($slots['11:00']['available']);
        $this->assertSame('full', $slots['11:00']['reason']);
    }

    public function test_rejects_inactive_service_and_past_dates(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00', SalonSetting::TIMEZONE));

        $inactive = Service::factory()->inactive()->create();
        $active = Service::factory()->create();

        $this->getJson("/api/availability?service_id={$inactive->id}&date=2026-12-08")
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        $this->getJson("/api/availability?service_id={$active->id}&date=2026-12-07")
            ->assertStatus(422)
            ->assertJsonPath('status', false);
    }
}
