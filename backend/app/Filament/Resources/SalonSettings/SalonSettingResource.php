<?php

namespace App\Filament\Resources\SalonSettings;

use App\Filament\Resources\SalonSettings\Pages\CreateSalonSetting;
use App\Filament\Resources\SalonSettings\Pages\EditSalonSetting;
use App\Filament\Resources\SalonSettings\Pages\ListSalonSettings;
use App\Models\SalonSetting;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SalonSettingResource extends Resource
{
    protected static ?string $model = SalonSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Salon Settings';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return ! SalonSetting::query()->exists();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Phnom Penh Salon Operating Configuration (UTC+7)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('salon_name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TimePicker::make('open_time')
                            ->label('Opening Time')
                            ->seconds(false)
                            ->required(),
                        TimePicker::make('close_time')
                            ->label('Closing Time')
                            ->seconds(false)
                            ->required()
                            ->after('open_time'),
                        TextInput::make('slot_interval_minutes')
                            ->label('Slot Interval')
                            ->required()
                            ->integer()
                            ->minValue(5)
                            ->maxValue(120)
                            ->suffix('min'),
                        TextInput::make('max_concurrent_bookings')
                            ->label('Concurrent Capacity')
                            ->required()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(50)
                            ->helperText('Maximum overlapping appointments allowed at the same time.'),
                        TextInput::make('cancellation_cutoff_minutes')
                            ->label('Customer Cancellation Cutoff')
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(1440)
                            ->suffix('min')
                            ->helperText('Minutes before appointment start time after which customers cannot self-cancel.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([
                TextColumn::make('salon_name')
                    ->label('Salon Name'),
                TextColumn::make('open_time')
                    ->label('Hours (UTC+7)')
                    ->formatStateUsing(fn (SalonSetting $record): string => sprintf(
                        '%s – %s',
                        substr((string) $record->open_time, 0, 5),
                        substr((string) $record->close_time, 0, 5),
                    )),
                TextColumn::make('slot_interval_minutes')
                    ->label('Slot Interval')
                    ->suffix(' min'),
                TextColumn::make('max_concurrent_bookings')
                    ->label('Capacity'),
                TextColumn::make('cancellation_cutoff_minutes')
                    ->label('Cancel Cutoff')
                    ->suffix(' min'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSalonSettings::route('/'),
            'create' => CreateSalonSetting::route('/create'),
            'edit' => EditSalonSetting::route('/{record}/edit'),
        ];
    }
}
