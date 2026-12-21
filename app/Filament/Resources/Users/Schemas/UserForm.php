<?php

namespace App\Filament\Resources\Users\Schemas;

use Closure;
use App\Models\User;
use App\Enums\Role;
use App\Enums\Specialization;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

use function Laravel\Prompts\title;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')
                    ->email()
                    ->maxLength(255)
                    ->mutateStateForValidationUsing(fn (?string $state) => User::normalizeEmail((string) $state))
                    ->unique(ignoreRecord: true)
                    ->required(),
                TextInput::make('password')
                    ->password()
                    ->minLength(8)
                    ->required(fn($livewire) => $livewire instanceof \Filament\Resources\Pages\CreateRecord)
                    ->dehydrateStateUsing(fn($state) => filled($state) ? bcrypt($state) : null)
                    ->dehydrated(fn($state) => filled($state))
                    ->label('Password')
                    ->helperText(fn ($livewire) => $livewire instanceof \Filament\Resources\Pages\CreateRecord ? null : 'Leave empty to keep the current password.'),
                Select::make('role')
                    ->options(Role::optionsBasedOnUserRole())
                    // Nobody changes their own role, so there is always a root user left.
                    ->disabled(fn (?User $record) => (bool) $record?->is(auth()->user()))
                    ->helperText(fn (?User $record) => $record?->is(auth()->user()) ? 'You cannot change your own role.' : null)
                    ->rules([
                        fn (?User $record) => function (string $attribute, $value, Closure $fail) use ($record) {
                            if ($record && $value !== $record->role->value && $problem = $record->roleChangeProblem()) {
                                $fail($problem);
                            }
                        },
                    ])
                    ->required()
                    ->live(),
                Group::make()
                    ->relationship('doctor')
                    ->schema([
                        Select::make('specialization')
                            ->label("Doctor Specialization")
                            ->options(Specialization::class)
                            ->required()
                            ->live(),

                        CheckboxList::make('services')
                            ->relationship(
                                name: 'services',
                                titleAttribute: 'name'
                            )
                            ->options(function (Get $get) {
                                $specialization = $get('specialization');

                                if (!$specialization) {
                                    return [];
                                }

                                return \App\Models\Service::query()
                                    ->where('specialization', $specialization)
                                    ->pluck('name', 'id');
                            })
                            ->columns(2)
                            ->searchable()
                            ->required(),
                    ])
                    ->visible(fn(Get $get) => $get('role') == Role::DOCTOR->value),
                Group::make()
                    ->relationship('patient')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('weight')
                                    ->label('Weight (kg)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(500)
                                    ->required(),
                                TextInput::make('height')
                                    ->label('Height (cm)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(300)
                                    ->required(),
                                DatePicker::make('dob')
                                    ->label('Date of Birth')
                                    ->after('1900-01-01')
                                    ->before('today')
                                    ->required(),
                            ]),
                    ])
                    ->visible(fn(Get $get) => $get('role') == Role::PATIENT->value),
            ])
            ->columns(1);
    }
}
