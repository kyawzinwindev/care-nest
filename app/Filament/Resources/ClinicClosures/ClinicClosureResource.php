<?php

namespace App\Filament\Resources\ClinicClosures;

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

    protected static string|BackedEnum|null $navigationIcon = Heroicon::NoSymbol;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('doctor_id')
                ->label('Who is away')
                ->options(fn () => Doctor::with('user')->get()->pluck('user.name', 'id'))
                ->placeholder('Everyone (clinic closed)')
                ->searchable(),
            TextInput::make('reason')->maxLength(255),
            DatePicker::make('starts_on')->label('First day')->required(),
            DatePicker::make('ends_on')->label('Last day')->afterOrEqual('starts_on')->required(),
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
                    ->color(fn (int $state) => $state > 0 ? 'warning' : 'gray'),
            ])
            ->recordActions([
                EditAction::make()->after(fn (ClinicClosure $record) => ManageClinicClosures::warnAboutAppointments($record)),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClinicClosures::route('/')];
    }
}
