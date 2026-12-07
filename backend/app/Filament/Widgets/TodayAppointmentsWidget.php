<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Models\SalonSetting;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodayAppointmentsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = "Today's Schedule (Asia/Phnom_Penh)";

    public function table(Table $table): Table
    {
        $today = Carbon::now(SalonSetting::TIMEZONE)->toDateString();

        return $table
            ->query(
                fn (): Builder => Appointment::query()
                    ->with(['customer', 'service', 'handler'])
                    ->where('appointment_date', $today)
                    ->orderBy('start_time'),
            )
            ->columns([
                TextColumn::make('start_time')
                    ->label('Time')
                    ->formatStateUsing(fn (Appointment $record): string => sprintf(
                        '%s – %s',
                        substr((string) $record->start_time, 0, 5),
                        substr((string) $record->end_time, 0, 5),
                    )),
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->description(fn (Appointment $record): ?string => $record->customer?->phone),
                TextColumn::make('service_name_snapshot')
                    ->label('Service')
                    ->description(fn (Appointment $record): string => sprintf(
                        '$%s • %d min',
                        number_format((float) $record->service_price_snapshot, 2),
                        $record->service_duration_snapshot,
                    )),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('queue_number')
                    ->label('Queue #')
                    ->placeholder('—'),
            ])
            ->recordActions([
                AppointmentResource::makeConfirmAction(),
                AppointmentResource::makeRejectAction(),
                AppointmentResource::makeCancelAction(),
            ])
            ->emptyStateHeading('No appointments scheduled for today');
    }
}
