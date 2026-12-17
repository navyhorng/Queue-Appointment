<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Build the full list of schedule slots and their availability for a given service and date.
     *
     * @return array{
     *     date: string,
     *     timezone: string,
     *     service_id: int,
     *     service_name: string,
     *     duration_minutes: int,
     *     open_time: string,
     *     close_time: string,
     *     slot_interval_minutes: int,
     *     max_concurrent_bookings: int,
     *     slots: list<array{
     *         start_time: string,
     *         end_time: string,
     *         available: bool,
     *         remaining_capacity: int,
     *         reason: string
     *     }>
     * }
     */
    public function getSlotsForDate(Service $service, string $date, ?Carbon $now = null): array
    {
        if (! $service->is_active) {
            throw new BusinessRuleException('The selected service is currently unavailable.', 422);
        }

        $settings = SalonSetting::current();
        $now = ($now ?? Carbon::now(SalonSetting::TIMEZONE))->copy()->setTimezone(SalonSetting::TIMEZONE);

        $open = $this->parseDateTime($date, $settings->open_time);
        $close = $this->parseDateTime($date, $settings->close_time);

        $blockingAppointments = Appointment::query()
            ->where('appointment_date', $date)
            ->whereIn('status', AppointmentStatus::blockingValues())
            ->get(['start_time', 'end_time']);

        $slots = [];
        $cursor = $open->copy();

        while (true) {
            $slotEnd = $cursor->copy()->addMinutes($service->duration_minutes);
            if ($slotEnd->greaterThan($close)) {
                break;
            }

            $startStr = $cursor->format('H:i:s');
            $endStr = $slotEnd->format('H:i:s');

            $isPast = $cursor->lessThanOrEqualTo($now);
            $overlapping = $this->countOverlapping($blockingAppointments, $startStr, $endStr);
            $remaining = max(0, $settings->max_concurrent_bookings - $overlapping);

            $available = ! $isPast && $remaining > 0;
            $reason = $isPast ? 'past' : ($remaining > 0 ? 'available' : 'full');

            $slots[] = [
                'start_time' => $cursor->format('H:i'),
                'end_time' => $slotEnd->format('H:i'),
                'available' => $available,
                'remaining_capacity' => $isPast ? 0 : $remaining,
                'reason' => $reason,
            ];

            $cursor->addMinutes($settings->slot_interval_minutes);
        }

        return [
            'date' => $date,
            'timezone' => SalonSetting::TIMEZONE,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'service_name_km' => $service->name_km,
            'duration_minutes' => $service->duration_minutes,
            'open_time' => substr((string) $settings->open_time, 0, 5),
            'close_time' => substr((string) $settings->close_time, 0, 5),
            'slot_interval_minutes' => $settings->slot_interval_minutes,
            'max_concurrent_bookings' => $settings->max_concurrent_bookings,
            'slots' => $slots,
        ];
    }

    /**
     * Re-verify slot availability inside an active database transaction with row locking.
     *
     * @return array{start_time: string, end_time: string}
     */
    public function assertSlotAvailableForBooking(
        Service $service,
        SalonSetting $settings,
        string $date,
        string $startTime,
        ?Carbon $now = null,
    ): array {
        if (! $service->is_active) {
            throw new BusinessRuleException('The selected service is currently unavailable.', 422);
        }

        $now = ($now ?? Carbon::now(SalonSetting::TIMEZONE))->copy()->setTimezone(SalonSetting::TIMEZONE);
        $normalizedStart = $this->normalizeTime($startTime);

        $open = $this->parseDateTime($date, $settings->open_time);
        $close = $this->parseDateTime($date, $settings->close_time);
        $slotStart = $this->parseDateTime($date, $normalizedStart);
        $slotEnd = $slotStart->copy()->addMinutes($service->duration_minutes);

        if ($slotStart->lessThan($open) || $slotEnd->greaterThan($close)) {
            throw new BusinessRuleException('The selected time falls outside salon operating hours.', 422);
        }

        $minutesFromOpen = (int) $open->diffInMinutes($slotStart, false);
        if ($minutesFromOpen < 0 || $minutesFromOpen % $settings->slot_interval_minutes !== 0) {
            throw new BusinessRuleException(
                "Appointment start time must align with {$settings->slot_interval_minutes}-minute intervals.",
                422,
            );
        }

        if ($slotStart->lessThanOrEqualTo($now)) {
            throw new BusinessRuleException('Cannot book an appointment in the past.', 422);
        }

        $startStr = $slotStart->format('H:i:s');
        $endStr = $slotEnd->format('H:i:s');

        $blockingAppointments = Appointment::query()
            ->where('appointment_date', $date)
            ->whereIn('status', AppointmentStatus::blockingValues())
            ->lockForUpdate()
            ->get(['id', 'start_time', 'end_time']);

        $overlapping = $this->countOverlapping($blockingAppointments, $startStr, $endStr);

        if ($overlapping >= $settings->max_concurrent_bookings) {
            throw new BusinessRuleException('The selected time slot is no longer available.', 409);
        }

        return [
            'start_time' => $startStr,
            'end_time' => $endStr,
        ];
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     */
    private function countOverlapping(Collection $appointments, string $startTime, string $endTime): int
    {
        return $appointments->filter(function (Appointment $existing) use ($startTime, $endTime): bool {
            $existingStart = $this->normalizeTime((string) $existing->start_time);
            $existingEnd = $this->normalizeTime((string) $existing->end_time);

            return $existingStart < $endTime && $existingEnd > $startTime;
        })->count();
    }

    private function parseDateTime(string $date, string $time): Carbon
    {
        return Carbon::parse(
            sprintf('%s %s', $date, $this->normalizeTime($time)),
            SalonSetting::TIMEZONE,
        );
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? "{$time}:00" : $time;
    }
}
