<?php

namespace App\Filament\Resources\ClinicClosures;

use UnitEnum;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Callout;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\ClinicClosures\Pages\ManageClinicClosures;
use App\Models\ClinicClosure;
use App\Models\Doctor;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClinicClosureResource extends Resource
{
    protected static ?string $model = ClinicClosure::class;

    protected static ?string $modelLabel = 'holiday or leave';

    protected static ?string $pluralModelLabel = 'holidays and leave';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Holidays and leave';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::NoSymbol;

    protected static string|UnitEnum|null $navigationGroup = 'Daily work';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(fn (Get $get) => self::affectedCount($get).' appointment(s) are already booked on these days')
                ->description('Saving does not change them. You will need to reschedule or cancel each one.')
                ->warning()
                ->columnSpanFull()
                ->visible(fn (Get $get) => self::affectedCount($get) > 0),
            Select::make('doctor_id')
                ->live()
                ->label('Who is away')
                ->options(fn () => Doctor::with('user')->get()->pluck('user.name', 'id'))
                ->placeholder('Everyone (clinic closed)')
                ->searchable(),
            TextInput::make('reason')->maxLength(255),
            DatePicker::make('starts_on')->live()->label('First day')->required(),
            DatePicker::make('ends_on')->live()->label('Last day')->afterOrEqual('starts_on')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('doctor.user'))
            ->defaultSort('starts_on', 'desc')
            ->columns([
                TextColumn::make('doctor.user.name')->label('Who is away')->placeholder('Everyone (clinic closed)'),
                TextColumn::make('starts_on')->label('First day')->date()->sortable(),
                TextColumn::make('ends_on')->label('Last day')->date()->sortable(),
                TextColumn::make('reason')->placeholder('None'),
                TextColumn::make('affected')
                    ->label('Appointments to move')
                    ->state(fn (ClinicClosure $record) => $record->affectedAppointments()->count())
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'warning' : 'gray')
                    ->url(fn (ClinicClosure $record, int $state) => $state > 0 ? self::affectedUrl($record) : null),
            ])
            ->recordActions([
                EditAction::make()->after(fn (ClinicClosure $record) => ManageClinicClosures::warnAboutAppointments($record)),
                DeleteAction::make(),
            ]);
    }

    /**
     * How many open appointments the dates in the form would affect.
     */
    private static function affectedCount(Get $get): int
    {
        if (blank($get('starts_on')) || blank($get('ends_on'))) {
            return 0;
        }

        return (new ClinicClosure([
            'doctor_id' => $get('doctor_id') ?: null,
            'starts_on' => $get('starts_on'),
            'ends_on' => $get('ends_on'),
        ]))->affectedAppointments()->count();
    }

    public static function affectedUrl(ClinicClosure $closure): string
    {
        return AppointmentResource::getUrl('index', ['filters' => array_filter([
            'visit' => ['from' => $closure->starts_on->format('Y-m-d'), 'until' => $closure->ends_on->format('Y-m-d')],
            'doctor' => $closure->doctor_id ? ['value' => $closure->doctor_id] : null,
        ])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClinicClosures::route('/')];
    }
}
