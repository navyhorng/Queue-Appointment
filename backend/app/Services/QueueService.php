<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QueueService
{
    public function checkIn(Appointment $appointment, User $actor): Appointment
    {
        $settings = SalonSetting::current();

        return DB::transaction(function () use ($appointment, $actor, $settings): Appointment {
            // Serialize check-in numbering for today via singleton settings lock.
            SalonSetting::query()
                ->whereKey($settings->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = Carbon::now(SalonSetting::TIMEZONE);
            $today = $now->toDateString();

            if ($locked->appointment_date !== $today) {
                throw new BusinessRuleException(
                    'Only confirmed appointments scheduled for today can be checked in.',
                    409,
                );
            }

            if (! $locked->status->canTransitionTo(AppointmentStatus::CheckedIn)) {
                throw new BusinessRuleException(
                    "Cannot check in an appointment with status '{$locked->status->label()}'.",
                    409,
                );
            }

            $maxQueueNumber = (int) Appointment::query()
                ->where('appointment_date', $today)
                ->whereNotNull('queue_number')
                ->max('queue_number');

            $nextQueueNumber = $maxQueueNumber + 1;

            $locked->update([
                'status' => AppointmentStatus::CheckedIn,
                'queue_number' => $nextQueueNumber,
                'checked_in_at' => $now,
                'handled_by' => $actor->id,
            ]);

            $locked->setAttribute('queue_position', $this->queuePositionFor($locked));

            return $locked->load(['customer', 'service', 'handler']);
        });
    }

    /**
     * Build the deterministic daily queue snapshot from backend data.
     *
     * @return array{
     *     date: string,
     *     timezone: string,
     *     summary: array{
     *         serving: int,
     *         waiting: int,
     *         confirmed_remaining: int,
     *         completed: int,
     *         no_show: int,
     *         cancelled: int
     *     },
     *     serving: Collection<int, Appointment>,
     *     waiting: Collection<int, Appointment>
     * }
     */
    public function getDailyQueue(?string $date = null): array
    {
        $targetDate = $date ?: Carbon::now(SalonSetting::TIMEZONE)->toDateString();

        $serving = Appointment::query()
            ->with(['customer', 'service', 'handler'])
            ->where('appointment_date', $targetDate)
            ->where('status', AppointmentStatus::Serving->value)
            ->orderBy('started_at')
            ->orderBy('queue_number')
            ->orderBy('id')
            ->get();

        $waiting = Appointment::query()
            ->with(['customer', 'service', 'handler'])
            ->where('appointment_date', $targetDate)
            ->where('status', AppointmentStatus::CheckedIn->value)
            ->orderBy('queue_number')
            ->orderBy('checked_in_at')
            ->orderBy('id')
            ->get()
            ->values();

        foreach ($waiting as $index => $item) {
            $item->setAttribute('queue_position', $index + 1);
        }

        $statusCounts = Appointment::query()
            ->where('appointment_date', $targetDate)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'date' => $targetDate,
            'timezone' => SalonSetting::TIMEZONE,
            'summary' => [
                'serving' => $serving->count(),
                'waiting' => $waiting->count(),
                'confirmed_remaining' => (int) ($statusCounts[AppointmentStatus::Confirmed->value] ?? 0),
                'completed' => (int) ($statusCounts[AppointmentStatus::Completed->value] ?? 0),
                'no_show' => (int) ($statusCounts[AppointmentStatus::NoShow->value] ?? 0),
                'cancelled' => (int) ($statusCounts[AppointmentStatus::Cancelled->value] ?? 0),
            ],
            'serving' => $serving,
            'waiting' => $waiting,
        ];
    }

    public function callNext(User $actor): Appointment
    {
        $settings = SalonSetting::current();

        return DB::transaction(function () use ($actor, $settings): Appointment {
            // Serialize concurrent call-next requests across staff members.
            SalonSetting::query()
                ->whereKey($settings->id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = Carbon::now(SalonSetting::TIMEZONE);
            $today = $now->toDateString();

            $next = Appointment::query()
                ->where('appointment_date', $today)
                ->where('status', AppointmentStatus::CheckedIn->value)
                ->orderBy('queue_number')
                ->orderBy('checked_in_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $next) {
                throw new BusinessRuleException('No checked-in customers are waiting in the queue.', 409);
            }

            $next->update([
                'status' => AppointmentStatus::Serving,
                'called_at' => $now,
                'started_at' => $now,
                'handled_by' => $actor->id,
            ]);

            return $next->load(['customer', 'service', 'handler']);
        });
    }

    public function startServing(Appointment $appointment, User $actor): Appointment
    {
        return DB::transaction(function () use ($appointment, $actor): Appointment {
            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = Carbon::now(SalonSetting::TIMEZONE);
            $today = $now->toDateString();

            if ($locked->appointment_date !== $today) {
                throw new BusinessRuleException(
                    'Only checked-in appointments scheduled for today can be started.',
                    409,
                );
            }

            if (! $locked->status->canTransitionTo(AppointmentStatus::Serving)) {
                throw new BusinessRuleException(
                    "Cannot start serving an appointment with status '{$locked->status->label()}'.",
                    409,
                );
            }

            $locked->update([
                'status' => AppointmentStatus::Serving,
                'called_at' => $locked->called_at ?? $now,
                'started_at' => $now,
                'handled_by' => $actor->id,
            ]);

            return $locked->load(['customer', 'service', 'handler']);
        });
    }

    public function complete(Appointment $appointment, User $actor): Appointment
    {
        return DB::transaction(function () use ($appointment, $actor): Appointment {
            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canTransitionTo(AppointmentStatus::Completed)) {
                throw new BusinessRuleException(
                    "Cannot complete an appointment with status '{$locked->status->label()}'.",
                    409,
                );
            }

            $locked->update([
                'status' => AppointmentStatus::Completed,
                'completed_at' => Carbon::now(SalonSetting::TIMEZONE),
                'handled_by' => $actor->id,
            ]);

            return $locked->load(['customer', 'service', 'handler']);
        });
    }

    public function markNoShow(Appointment $appointment, User $actor): Appointment
    {
        return DB::transaction(function () use ($appointment, $actor): Appointment {
            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canTransitionTo(AppointmentStatus::NoShow)) {
                throw new BusinessRuleException(
                    "Cannot mark an appointment with status '{$locked->status->label()}' as no-show.",
                    409,
                );
            }

            $locked->update([
                'status' => AppointmentStatus::NoShow,
                'handled_by' => $actor->id,
            ]);

            return $locked->load(['customer', 'service', 'handler']);
        });
    }

    public function queuePositionFor(Appointment $appointment): ?int
    {
        if ($appointment->status !== AppointmentStatus::CheckedIn || $appointment->queue_number === null) {
            return null;
        }

        $ahead = Appointment::query()
            ->where('appointment_date', $appointment->appointment_date)
            ->where('status', AppointmentStatus::CheckedIn->value)
            ->where('queue_number', '<', $appointment->queue_number)
            ->count();

        return $ahead + 1;
    }
}
