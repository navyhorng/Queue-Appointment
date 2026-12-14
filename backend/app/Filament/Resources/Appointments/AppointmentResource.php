<?php

namespace App\Filament\Resources\Appointments;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Appointments\Pages\ViewAppointment;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Services\AppointmentService;
use App\Services\QueueService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Appointments';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return Builder<Appointment>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['customer', 'service', 'handler']);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Appointment::query()
            ->where('status', AppointmentStatus::Pending->value)
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Appointment Summary')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('id')
                            ->label('Reference')
                            ->prefix('#'),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('queue_number')
                            ->label('Queue #')
                            ->prefix('Q')
                            ->placeholder('Not checked in'),
                        TextEntry::make('appointment_date')
                            ->label('Date (Asia/Phnom_Penh)')
                            ->date('D, M d, Y'),
                        TextEntry::make('start_time')
                            ->label('Time Window')
                            ->formatStateUsing(fn (Appointment $record): string => sprintf(
                                '%s – %s',
                                substr((string) $record->start_time, 0, 5),
                                substr((string) $record->end_time, 0, 5),
                            )),
                        TextEntry::make('handler.name')
                            ->label('Handled By')
                            ->placeholder('Unassigned'),
                    ]),

                Section::make('Customer & Booked Service Snapshot')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('customer.name')
                            ->label('Customer Name'),
                        TextEntry::make('customer.phone')
                            ->label('Customer Phone')
                            ->placeholder('—'),
                        TextEntry::make('customer.email')
                            ->label('Customer Email')
                            ->placeholder('—'),
                        TextEntry::make('service_name_snapshot')
                            ->label('Service (Booked)'),
                        TextEntry::make('service_price_snapshot')
                            ->label('Agreed Price')
                            ->money('USD'),
                        TextEntry::make('service_duration_snapshot')
                            ->label('Agreed Duration')
                            ->suffix(' min'),
                    ]),

                Section::make('Notes & Audit Trail')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('notes')
                            ->label('Customer Notes')
                            ->placeholder('None')
                            ->columnSpanFull(),
                        TextEntry::make('rejection_reason')
                            ->placeholder('—'),
                        TextEntry::make('cancellation_reason')
                            ->placeholder('—'),
                        TextEntry::make('checked_in_at')
                            ->dateTime('M d, Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('called_at')
                            ->dateTime('M d, Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('started_at')
                            ->dateTime('M d, Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('completed_at')
                            ->dateTime('M d, Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('cancelled_at')
                            ->dateTime('M d, Y H:i')
                            ->placeholder('—'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('appointment_date', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('appointment_date')
                    ->label('Date')
                    ->date('M d, Y')
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Time')
                    ->formatStateUsing(fn (Appointment $record): string => sprintf(
                        '%s – %s',
                        substr((string) $record->start_time, 0, 5),
                        substr((string) $record->end_time, 0, 5),
                    ))
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Appointment $record): ?string => $record->customer?->phone),
                TextColumn::make('service_name_snapshot')
                    ->label('Service')
                    ->searchable()
                    ->description(fn (Appointment $record): string => sprintf(
                        '$%s • %d min',
                        number_format((float) $record->service_price_snapshot, 2),
                        $record->service_duration_snapshot,
                    )),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('queue_number')
                    ->label('Queue #')
                    ->prefix('Q')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('handler.name')
                    ->label('Handled By')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(AppointmentStatus::class),
                Filter::make('today')
                    ->label('Today (Phnom Penh)')
                    ->query(fn (Builder $query): Builder => $query->where(
                        'appointment_date',
                        Carbon::now(SalonSetting::TIMEZONE)->toDateString(),
                    )),
                Filter::make('pending_only')
                    ->label('Pending Requests')
                    ->query(fn (Builder $query): Builder => $query->where('status', AppointmentStatus::Pending->value)),
                Filter::make('appointment_date')
                    ->form([
                        DatePicker::make('date')->label('Specific Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['date'] ?? null,
                            fn (Builder $q, string $date): Builder => $q->where('appointment_date', $date),
                        );
                    }),
            ])
            ->recordActions([
                self::makeConfirmAction(),
                self::makeRejectAction(),
                self::makeCheckInAction(),
                self::makeStartServingAction(),
                self::makeCompleteAction(),
                self::makeNoShowAction(),
                self::makeCancelAction(),
                ViewAction::make(),
            ]);
    }

    public static function makeConfirmAction(): Action
    {
        return Action::make('confirm')
            ->label('Confirm')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Pending)
            ->action(function (Appointment $record): void {
                try {
                    app(AppointmentService::class)->confirm($record, auth()->user());
                    Notification::make()
                        ->title("Appointment #{$record->id} confirmed.")
                        ->success()
                        ->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->title($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function makeRejectAction(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Pending)
            ->form([
                Textarea::make('reason')
                    ->label('Rejection Reason (optional)')
                    ->maxLength(500),
            ])
            ->action(function (Appointment $record, array $data): void {
                try {
                    app(AppointmentService::class)->reject($record, auth()->user(), $data['reason'] ?? null);
                    Notification::make()
                        ->title("Appointment #{$record->id} rejected.")
                        ->warning()
                        ->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->title($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function makeCheckInAction(): Action
    {
        return Action::make('check_in')
            ->label('Check In')
            ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
            ->color('primary')
            ->requiresConfirmation()
            ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Confirmed
                && $record->appointment_date === Carbon::now(SalonSetting::TIMEZONE)->toDateString())
            ->action(function (Appointment $record): void {
                try {
                    $updated = app(QueueService::class)->checkIn($record, auth()->user());
                    Notification::make()
                        ->title("Checked in — assigned Queue Q{$updated->queue_number}.")
                        ->success()
                        ->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->title($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function makeStartServingAction(): Action
    {
        return Action::make('start_serving')
            ->label('Start')
            ->icon(Heroicon::OutlinedPlay)
            ->color('info')
            ->requiresConfirmation()
            ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::CheckedIn
                && $record->appointment_date === Carbon::now(SalonSetting::TIMEZONE)->toDateString())
            ->action(function (Appointment $record): void {
                try {
                    app(QueueService::class)->startServing($record, auth()->user());
                    Notification::make()
                        ->title("Now serving Appointment #{$record->id}.")
                        ->success()
                        ->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->title($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function makeCompleteAction(): Action
    {
        return Action::make('complete')
            ->label('Complete')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Serving)
            ->action(function (Appointment $record): void {
                try {
                    app(QueueService::class)->complete($record, auth()->user());
                    Notification::make()
                        ->title("Appointment #{$record->id} completed.")
                        ->success()
                        ->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->title($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function makeNoShowAction(): Action
    {
        return Action::make('no_show')
            ->label('No-Show')
            ->icon(Heroicon::OutlinedUserMinus)
            ->color('warning')
            ->requiresConfirmation()
            ->visible(fn (Appointment $record): bool => $record->status->canTransitionTo(AppointmentStatus::NoShow))
            ->action(function (Appointment $record): void {
                try {
                    app(QueueService::class)->markNoShow($record, auth()->user());
                    Notification::make()
                        ->title("Appointment #{$record->id} marked as no-show.")
                        ->warning()
                        ->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->title($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function makeCancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancel')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('gray')
            ->visible(fn (Appointment $record): bool => $record->status->canTransitionTo(AppointmentStatus::Cancelled))
            ->form([
                Textarea::make('reason')
                    ->label('Cancellation Reason (optional)')
                    ->maxLength(500),
            ])
            ->action(function (Appointment $record, array $data): void {
                try {
                    app(AppointmentService::class)->cancelByStaff($record, auth()->user(), $data['reason'] ?? null);
                    Notification::make()
                        ->title("Appointment #{$record->id} cancelled.")
                        ->success()
                        ->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()
                        ->title($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppointments::route('/'),
            'view' => ViewAppointment::route('/{record}'),
        ];
    }
}
