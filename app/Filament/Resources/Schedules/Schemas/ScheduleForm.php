<?php

namespace App\Filament\Resources\Schedules\Schemas;

use App\Enums\Role;
use App\Models\Branch;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class ScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('doctor_id')
                    ->relationship(
                        'doctor',
                        'id',
                        modifyQueryUsing: fn($query) => $query->whereHas(
                            'user',
                            fn($q) => $q->where('role', Role::DOCTOR)
                        )
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn($record) => $record->user->name
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->visible(fn() => in_array(Auth::user()->role, [Role::ROOT, Role::ADMIN])),
                    
                Select::make('branch_id')
                    ->label('Branch')
                    ->relationship(
                        'branch',
                        'name',
                        modifyQueryUsing: fn ($query, $record) => $query->where(fn ($query) => $query
                            ->where('is_active', true)
                            ->when($record?->branch_id, fn ($query, $id) => $query->orWhere('id', $id))),
                    )
                    ->required()
                    ->visible(fn () => Branch::where('is_active', true)->exists()),

                DatePicker::make('date')
                    ->helperText('A schedule can be edited until its first booking.')
                    ->required(),

                TimePicker::make('start_time')
                    ->seconds(false)
                    ->before('end_time')
                    ->required(),

                TimePicker::make('end_time')
                    ->seconds(false)
                    ->after('start_time')
                    ->required(),

                TextInput::make('slot_duration_minutes')
                    ->integer()
                    ->minValue(5)
                    ->maxValue(240)
                    ->default(30)
                    ->suffix('minutes')
                    ->helperText('The hours are divided into visits of this length.')
                    ->required(),
            ]);
    }
}
