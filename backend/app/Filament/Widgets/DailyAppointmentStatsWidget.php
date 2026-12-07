<?php

namespace App\Filament\Widgets;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use Carbon\Carbon;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DailyAppointmentStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $today = Carbon::now(SalonSetting::TIMEZONE)->toDateString();

        $todayCounts = Appointment::query()
            ->where('appointment_date', $today)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalToday = (int) $todayCounts->sum();
        $pendingToday = (int) ($todayCounts[AppointmentStatus::Pending->value] ?? 0);
        $confirmedToday = (int) ($todayCounts[AppointmentStatus::Confirmed->value] ?? 0);
        $inQueueToday = (int) ($todayCounts[AppointmentStatus::CheckedIn->value] ?? 0)
            + (int) ($todayCounts[AppointmentStatus::Serving->value] ?? 0);
        $completedToday = (int) ($todayCounts[AppointmentStatus::Completed->value] ?? 0);
        $cancelledOrNoShowToday = (int) ($todayCounts[AppointmentStatus::Cancelled->value] ?? 0)
            + (int) ($todayCounts[AppointmentStatus::NoShow->value] ?? 0);

        $allPendingCount = Appointment::query()
            ->where('status', AppointmentStatus::Pending->value)
            ->count();

        $activeServicesCount = Service::query()->active()->count();

        return [
            Stat::make("Today's Appointments", $totalToday)
                ->description("Phnom Penh ({$today})")
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('primary'),
            Stat::make('Pending Requests', $allPendingCount)
                ->description("{$pendingToday} scheduled for today")
                ->icon(Heroicon::OutlinedClock)
                ->color($allPendingCount > 0 ? 'warning' : 'success'),
            Stat::make('Confirmed Today', $confirmedToday)
                ->description("{$inQueueToday} checked-in / serving")
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('info'),
            Stat::make('Completed Today', $completedToday)
                ->description("{$cancelledOrNoShowToday} cancelled / no-show")
                ->icon(Heroicon::OutlinedCheck)
                ->color('success'),
            Stat::make('Active Services', $activeServicesCount)
                ->description('Currently bookable')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray'),
        ];
    }
}
