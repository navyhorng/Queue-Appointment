<?php

namespace App\Filament\Widgets;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Services\QueueService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodayAppointmentsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = "Today's Schedule & Queue (Asia/Phnom_Penh)";

    public function table(Table $table): Table
    {
        $today = Carbon::now(SalonSetting::TIMEZONE)->toDateString();

        return $table
            ->query(
                fn (): Builder => Appointment::query()
                    ->with(['customer', 'service', 'handler'])
                    ->where('appointment_date', $today)
                    ->orderByRaw('CASE WHEN queue_number IS NULL THEN 1 ELSE 0 END, queue_number ASC')
                    ->orderBy('start_time'),
            )
            ->headerActions([
                Action::make('call_next')
                    ->label('Call Next Customer')
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        try {
                            $next = app(QueueService::class)->callNext(auth()->user());
                            Notification::make()
                                ->title("Called Q{$next->queue_number} — {$next->customer?->name}")
                                ->success()
                                ->send();
                        } catch (BusinessRuleException $e) {
                            Notification::make()
                                ->title($e->getMessage())
                                ->warning()
                                ->send();
                        }
                    }),
            ])
            ->columns([
                TextColumn::make('queue_number')
                    ->label('Queue #')
                    ->prefix('Q')
                    ->placeholder('—'),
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
            ])
            ->recordActions([
                AppointmentResource::makeConfirmAction(),
                AppointmentResource::makeRejectAction(),
                AppointmentResource::makeCheckInAction(),
                AppointmentResource::makeStartServingAction(),
                AppointmentResource::makeCompleteAction(),
                AppointmentResource::makeNoShowAction(),
                AppointmentResource::makeCancelAction(),
            ])
            ->emptyStateHeading('No appointments scheduled for today');
    }
}
