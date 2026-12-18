<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentStatusChanged;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
    ) {}

    public function createBooking(
        User $customer,
        int $serviceId,
        string $appointmentDate,
        string $startTime,
        ?string $notes = null,
    ): Appointment {
        // Ensure singleton settings row exists before locking inside transaction.
        $settings = SalonSetting::current();

        return DB::transaction(function () use ($customer, $serviceId, $appointmentDate, $startTime, $notes, $settings): Appointment {
            // Lock the singleton settings row to serialize concurrent bookings even on an empty date.
            $lockedSettings = SalonSetting::query()
                ->whereKey($settings->id)
                ->lockForUpdate()
                ->firstOrFail();

            $service = Service::query()->findOrFail($serviceId);

            $window = $this->availabilityService->assertSlotAvailableForBooking(
                $service,
                $lockedSettings,
                $appointmentDate,
                $startTime,
            );

            $appointment = Appointment::create([
                'customer_id' => $customer->id,
                'service_id' => $service->id,
                'service_name_snapshot' => $service->name,
                'service_name_km_snapshot' => $service->name_km,
                'service_price_snapshot' => $service->price,
                'service_duration_snapshot' => $service->duration_minutes,
                'appointment_date' => $appointmentDate,
                'start_time' => $window['start_time'],
                'end_time' => $window['end_time'],
                'status' => AppointmentStatus::Pending,
                'notes' => $notes,
            ]);

            $appointment->load(['customer', 'service', 'handler']);
            AppointmentStatusChanged::dispatchAfterCommit($appointment, byCustomer: true);

            return $appointment;
        });
    }

    public function confirm(Appointment $appointment, User $actor): Appointment
    {
        return DB::transaction(function () use ($appointment, $actor): Appointment {
            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canTransitionTo(AppointmentStatus::Confirmed)) {
                throw new BusinessRuleException(
                    "Cannot confirm an appointment with status '{$locked->status->label()}'.",
                    409,
                );
            }

            $locked->update([
                'status' => AppointmentStatus::Confirmed,
                'handled_by' => $actor->id,
            ]);

            $locked->load(['customer', 'service', 'handler']);
            AppointmentStatusChanged::dispatchAfterCommit($locked);

            return $locked;
        });
    }

    public function reject(Appointment $appointment, User $actor, ?string $reason = null): Appointment
    {
        return DB::transaction(function () use ($appointment, $actor, $reason): Appointment {
            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canTransitionTo(AppointmentStatus::Rejected)) {
                throw new BusinessRuleException(
                    "Cannot reject an appointment with status '{$locked->status->label()}'.",
                    409,
                );
            }

            $locked->update([
                'status' => AppointmentStatus::Rejected,
                'handled_by' => $actor->id,
                'rejection_reason' => $reason,
            ]);

            $locked->load(['customer', 'service', 'handler']);
            AppointmentStatusChanged::dispatchAfterCommit($locked);

            return $locked;
        });
    }

    public function cancelByCustomer(Appointment $appointment, User $customer, ?string $reason = null): Appointment
    {
        $settings = SalonSetting::current();

        return DB::transaction(function () use ($appointment, $customer, $reason, $settings): Appointment {
            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->customer_id !== $customer->id) {
                throw new BusinessRuleException('You are not authorized to cancel this appointment.', 403);
            }

            if (! in_array($locked->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)) {
                throw new BusinessRuleException(
                    "Cannot cancel an appointment with status '{$locked->status->label()}'.",
                    409,
                );
            }

            $now = Carbon::now(SalonSetting::TIMEZONE);
            $cutoffDeadline = $locked->startDateTime()->subMinutes($settings->cancellation_cutoff_minutes);

            if ($now->greaterThan($cutoffDeadline)) {
                throw new BusinessRuleException(
                    "Appointments must be cancelled at least {$settings->cancellation_cutoff_minutes} minutes before the scheduled start time.",
                    409,
                );
            }

            $locked->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_at' => $now,
                'cancellation_reason' => $reason,
            ]);

            $locked->load(['customer', 'service', 'handler']);
            AppointmentStatusChanged::dispatchAfterCommit($locked, byCustomer: true);

            return $locked;
        });
    }

    public function cancelByStaff(Appointment $appointment, User $actor, ?string $reason = null): Appointment
    {
        return DB::transaction(function () use ($appointment, $actor, $reason): Appointment {
            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canTransitionTo(AppointmentStatus::Cancelled)) {
                throw new BusinessRuleException(
                    "Cannot cancel an appointment with status '{$locked->status->label()}'.",
                    409,
                );
            }

            $locked->update([
                'status' => AppointmentStatus::Cancelled,
                'handled_by' => $actor->id,
                'cancelled_at' => Carbon::now(SalonSetting::TIMEZONE),
                'cancellation_reason' => $reason,
            ]);

            $locked->load(['customer', 'service', 'handler']);
            AppointmentStatusChanged::dispatchAfterCommit($locked);

            return $locked;
        });
    }
}
