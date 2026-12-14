<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;

class DashboardService
{
    /**
     * Compute backend-aggregated daily statistics and queue activity for the Owner Dashboard.
     *
     * @return array<string, mixed>
     */
    public function getDailySummary(?string $date = null): array
    {
        $targetDate = $date ?: Carbon::now(SalonSetting::TIMEZONE)->toDateString();

        $statusCounts = Appointment::query()
            ->where('appointment_date', $targetDate)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pending = (int) ($statusCounts[AppointmentStatus::Pending->value] ?? 0);
        $confirmed = (int) ($statusCounts[AppointmentStatus::Confirmed->value] ?? 0);
        $checkedIn = (int) ($statusCounts[AppointmentStatus::CheckedIn->value] ?? 0);
        $serving = (int) ($statusCounts[AppointmentStatus::Serving->value] ?? 0);
        $completed = (int) ($statusCounts[AppointmentStatus::Completed->value] ?? 0);
        $cancelled = (int) ($statusCounts[AppointmentStatus::Cancelled->value] ?? 0);
        $rejected = (int) ($statusCounts[AppointmentStatus::Rejected->value] ?? 0);
        $noShow = (int) ($statusCounts[AppointmentStatus::NoShow->value] ?? 0);

        $totalAppointments = $pending + $confirmed + $checkedIn + $serving + $completed + $cancelled + $rejected + $noShow;

        $allPendingRequests = Appointment::query()
            ->where('status', AppointmentStatus::Pending->value)
            ->count();

        $currentlyServingNumbers = Appointment::query()
            ->where('appointment_date', $targetDate)
            ->where('status', AppointmentStatus::Serving->value)
            ->whereNotNull('queue_number')
            ->orderBy('queue_number')
            ->pluck('queue_number')
            ->map(static fn ($num): int => (int) $num)
            ->values()
            ->all();

        $latestQueueNumber = Appointment::query()
            ->where('appointment_date', $targetDate)
            ->whereNotNull('queue_number')
            ->max('queue_number');

        $completedFromQueue = Appointment::query()
            ->where('appointment_date', $targetDate)
            ->where('status', AppointmentStatus::Completed->value)
            ->whereNotNull('queue_number')
            ->count();

        $serviceCounts = Service::query()
            ->selectRaw('is_active, COUNT(*) as aggregate')
            ->groupBy('is_active')
            ->pluck('aggregate', 'is_active');

        $staffCounts = User::query()
            ->where('role', UserRole::Staff->value)
            ->selectRaw('is_active, COUNT(*) as aggregate')
            ->groupBy('is_active')
            ->pluck('aggregate', 'is_active');

        return [
            'date' => $targetDate,
            'timezone' => SalonSetting::TIMEZONE,
            'appointments' => [
                'total' => $totalAppointments,
                'pending' => $pending,
                'confirmed' => $confirmed,
                'checked_in' => $checkedIn,
                'serving' => $serving,
                'completed' => $completed,
                'cancelled' => $cancelled,
                'rejected' => $rejected,
                'no_show' => $noShow,
                'all_pending_requests' => $allPendingRequests,
            ],
            'queue_activity' => [
                'currently_serving_count' => $serving,
                'waiting_count' => $checkedIn,
                'currently_serving_numbers' => $currentlyServingNumbers,
                'latest_queue_number' => $latestQueueNumber !== null ? (int) $latestQueueNumber : null,
                'completed_from_queue_count' => $completedFromQueue,
            ],
            'services' => [
                'active_count' => (int) ($serviceCounts[1] ?? 0),
                'inactive_count' => (int) ($serviceCounts[0] ?? 0),
            ],
            'staff' => [
                'active_count' => (int) ($staffCounts[1] ?? 0),
                'inactive_count' => (int) ($staffCounts[0] ?? 0),
            ],
        ];
    }
}
