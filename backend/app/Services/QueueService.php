<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentStatusChanged;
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
            $locked->load(['customer', 'service', 'handler']);
            AppointmentStatusChanged::dispatchAfterCommit($locked);

            return $locked;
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

            $next->load(['customer', 'service', 'handler']);
            AppointmentStatusChanged::dispatchAfterCommit($next);

            return $next;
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

            $locked->load(['customer', 'service', 'handler']);
            if ($locked->wasChanged('called_at')) {
                AppointmentStatusChanged::dispatchAfterCommit($locked);
            }

            return $locked;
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

    /**
     * Batch-attach backend-computed queue_position onto a collection of appointments without N+1 queries.
     *
     * @param  iterable<int, Appointment>  $appointments
     */
    public function attachQueuePositions(iterable $appointments): void
    {
        $checkedIn = collect($appointments)->filter(
            static fn (Appointment $appt): bool => $appt->status === AppointmentStatus::CheckedIn
                && $appt->queue_number !== null,
        );

        if ($checkedIn->isEmpty()) {
            return;
        }

        $dates = $checkedIn->pluck('appointment_date')->unique()->values()->all();

        $orderedByDate = Appointment::query()
            ->whereIn('appointment_date', $dates)
            ->where('status', AppointmentStatus::CheckedIn->value)
            ->whereNotNull('queue_number')
            ->orderBy('queue_number')
            ->orderBy('checked_in_at')
            ->orderBy('id')
            ->get(['id', 'appointment_date', 'queue_number'])
            ->groupBy('appointment_date');

        $positionMap = [];
        foreach ($orderedByDate as $date => $rows) {
            foreach ($rows->values() as $index => $row) {
                $positionMap[$date][$row->id] = $index + 1;
            }
        }

        foreach ($checkedIn as $appt) {
            $pos = $positionMap[$appt->appointment_date][$appt->id] ?? null;
            $appt->setAttribute('queue_position', $pos);
        }
    }

    /**
     * Build the authenticated customer's live queue tracking snapshot for today (Asia/Phnom_Penh).
     * Never exposes other customers' personal details — only aggregate queue numbers & wait estimates.
     *
     * @return array{
     *     date: string,
     *     timezone: string,
     *     last_updated_at: string,
     *     currently_serving_number: int|null,
     *     active_entry: array{
     *         queue_number: int,
     *         queue_date: string,
     *         queue_status: string,
     *         queue_position: int|null,
     *         people_ahead: int|null,
     *         estimated_wait_minutes: int|null,
     *         appointment: Appointment
     *     }|null,
     *     confirmed_today: Appointment|null,
     *     pending_today: Appointment|null
     * }
     */
    public function getCustomerQueueStatus(User $customer): array
    {
        $now = Carbon::now(SalonSetting::TIMEZONE);
        $today = $now->toDateString();
        $settings = SalonSetting::current();

        $todaysCustomerAppointments = Appointment::query()
            ->with(['service', 'handler'])
            ->where('customer_id', $customer->id)
            ->where('appointment_date', $today)
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        // Only numeric serving queue numbers & durations — zero PII of other customers.
        $servingToday = Appointment::query()
            ->where('appointment_date', $today)
            ->where('status', AppointmentStatus::Serving->value)
            ->orderBy('started_at')
            ->orderBy('queue_number')
            ->get(['id', 'queue_number', 'service_duration_snapshot', 'started_at']);

        $currentlyServingNumber = $servingToday->first()?->queue_number;

        $priority = [
            'serving' => 0,
            'called' => 1,
            'waiting' => 2,
            'completed' => 3,
            'skipped' => 4,
        ];

        $queuedCandidates = $todaysCustomerAppointments
            ->filter(static fn (Appointment $appt): bool => $appt->queue_number !== null && in_array($appt->status, [
                AppointmentStatus::Serving,
                AppointmentStatus::CheckedIn,
                AppointmentStatus::Completed,
                AppointmentStatus::NoShow,
            ], true))
            ->map(function (Appointment $appt): array {
                $queueStatus = match ($appt->status) {
                    AppointmentStatus::Serving => 'serving',
                    AppointmentStatus::CheckedIn => $appt->called_at !== null ? 'called' : 'waiting',
                    AppointmentStatus::Completed => 'completed',
                    AppointmentStatus::NoShow => 'skipped',
                    default => 'waiting',
                };

                return ['appointment' => $appt, 'queue_status' => $queueStatus];
            })
            ->sortBy(static fn (array $item): int => $priority[$item['queue_status']] ?? 99)
            ->values();

        $activeEntry = null;
        $selected = $queuedCandidates->first();

        if ($selected !== null) {
            /** @var Appointment $appt */
            $appt = $selected['appointment'];
            $queueStatus = $selected['queue_status'];

            $queuePosition = null;
            $peopleAhead = null;
            $estimatedWaitMinutes = null;

            if ($appt->status === AppointmentStatus::CheckedIn && $appt->queue_number !== null) {
                $waitingAhead = Appointment::query()
                    ->where('appointment_date', $today)
                    ->where('status', AppointmentStatus::CheckedIn->value)
                    ->where('queue_number', '<', $appt->queue_number)
                    ->get(['service_duration_snapshot']);

                $peopleAhead = $waitingAhead->count();
                $queuePosition = $peopleAhead + 1;
                $appt->setAttribute('queue_position', $queuePosition);

                if ($queueStatus === 'waiting') {
                    $estimatedWaitMinutes = $this->estimateWaitMinutes(
                        $waitingAhead,
                        $servingToday,
                        $settings->max_concurrent_bookings,
                        $now,
                    );
                }
            }

            $activeEntry = [
                'queue_number' => (int) $appt->queue_number,
                'queue_date' => $appt->appointment_date,
                'queue_status' => $queueStatus,
                'queue_position' => $queuePosition,
                'people_ahead' => $peopleAhead,
                'estimated_wait_minutes' => $estimatedWaitMinutes,
                'appointment' => $appt,
            ];
        }

        $confirmedToday = $todaysCustomerAppointments->first(
            static fn (Appointment $appt): bool => $appt->status === AppointmentStatus::Confirmed,
        );

        $pendingToday = $todaysCustomerAppointments->first(
            static fn (Appointment $appt): bool => $appt->status === AppointmentStatus::Pending,
        );

        return [
            'date' => $today,
            'timezone' => SalonSetting::TIMEZONE,
            'last_updated_at' => $now->toIso8601String(),
            'currently_serving_number' => $currentlyServingNumber,
            'active_entry' => $activeEntry,
            'confirmed_today' => $confirmedToday,
            'pending_today' => $pendingToday,
        ];
    }

    /**
     * Estimate wait time in minutes based on queued durations ahead, currently serving remaining time,
     * and configured salon concurrent capacity.
     *
     * @param  Collection<int, Appointment>  $waitingAhead
     * @param  Collection<int, Appointment>  $servingToday
     */
    private function estimateWaitMinutes(
        Collection $waitingAhead,
        Collection $servingToday,
        int $capacity,
        Carbon $now,
    ): int {
        $slots = max(1, $capacity);
        $queuedAheadMinutes = (int) $waitingAhead->sum('service_duration_snapshot');

        $servingWaitMinutes = 0;
        if ($servingToday->count() >= $slots) {
            $remainingPerChair = $servingToday->map(function (Appointment $serving) use ($now): int {
                $duration = max(5, (int) $serving->service_duration_snapshot);
                if (! $serving->started_at) {
                    return $duration;
                }

                $elapsed = max(0, (int) $serving->started_at->copy()->setTimezone(SalonSetting::TIMEZONE)->diffInMinutes($now, false));

                return max(5, $duration - $elapsed);
            });

            $servingWaitMinutes = (int) $remainingPerChair->min();
        }

        return $servingWaitMinutes + (int) ceil($queuedAheadMinutes / $slots);
    }
}
