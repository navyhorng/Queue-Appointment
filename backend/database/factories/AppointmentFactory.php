<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = Carbon::now(SalonSetting::TIMEZONE)->addDay()->toDateString();

        return [
            'customer_id' => User::factory(),
            'service_id' => Service::factory(),
            'handled_by' => null,
            'service_name_snapshot' => 'Haircut & Styling',
            'service_price_snapshot' => '15.00',
            'service_duration_snapshot' => 30,
            'appointment_date' => $date,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => AppointmentStatus::Pending,
            'notes' => null,
        ];
    }

    public function forService(Service $service): static
    {
        return $this->state(fn (array $attributes) => [
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'service_name_km_snapshot' => $service->name_km,
            'service_price_snapshot' => $service->price,
            'service_duration_snapshot' => $service->duration_minutes,
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AppointmentStatus::Confirmed,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }
}
