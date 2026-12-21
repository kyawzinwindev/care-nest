<?php

namespace App\Filament\Resources\Appointments\Schemas;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Enums\TimeSlotStatus;
use App\Enums\AppointmentStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class AppointmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('patient_id')
                    ->relationship(
                        'patient',
                        'id',
                        modifyQueryUsing: fn ($query) => $query->with('user')
                    )
                    ->getOptionLabelFromRecordUsing(fn (Patient $record) => self::patientLabel($record))
                    ->getSearchResultsUsing(fn (string $search) => Patient::with('user')
                        ->matching($search)
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Patient $patient) => [$patient->id => self::patientLabel($patient)])
                        ->all())
                    ->createOptionForm([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('phone')->tel()->required()->maxLength(30),
                        DatePicker::make('dob')->label('Date of birth')->before('today')->required(),
                    ])
                    ->createOptionModalHeading('New walk-in patient (no account)')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabled(fn ($record) => $record !== null),
                Select::make('doctor_id')
                    ->relationship(
                        'doctor',
                        'id',
                        modifyQueryUsing: fn($query) => $query->whereHas(
                            'user',
                            fn($q) => $q->where('role', Role::DOCTOR)
                        )->with('user')
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn($record) => $record->user->name
                    )
                    ->getSearchResultsUsing(fn (string $search) => self::searchDoctors($search))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->default(fn() => auth()->user()?->role === Role::DOCTOR ? auth()->user()?->doctor?->id : null)
                    ->disabled(fn ($record) => $record !== null)
                    ->dehydrated(fn ($component) => ! $component->isDisabled())
                    ->afterStateUpdated(fn(Set $set) => [
                        $set('service_id', null),
                        $set('schedule_id', null),
                        $set('time_slot_id', null),
                    ]),
                Select::make('service_id')
                    ->label("Available Services")
                    ->options(function (Get $get) {

                        $doctorId = $get('doctor_id');

                        if (!$doctorId) {
                            return [];
                        }

                        return \App\Models\Service::query()
                            ->whereHas(
                                'doctors',
                                fn($q) =>
                                $q->where('doctors.id', $doctorId)
                            )
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set, $state) {
                        if ($state) {
                            $service = \App\Models\Service::find($state);
                            $set('payment_amount', $service?->price);
                        } else {
                            $set('payment_amount', null);
                        }
                    })
                    ->disabled(fn ($record) => $record !== null),
                Select::make('schedule_id')
                    ->label("Available Schedules")
                    ->options(function (Get $get, $record) {

                        $doctorId = $get('doctor_id');

                        if (!$doctorId) {
                            return [];
                        }

                        return \App\Models\Schedule::query()
                            ->where('doctor_id', $doctorId)
                            ->when(! $record, fn ($query) => $query
                                ->open()
                                ->whereDate('date', '>=', now(config('clinic.timezone'))->toDateString()))
                            ->orderBy('date')
                            ->orderBy('start_time')
                            ->with('branch')
                            ->get()
                            ->mapWithKeys(fn ($schedule) => [
                                $schedule->id => ($schedule->branch ? $schedule->branch->name.': ' : '').$schedule->date->format('D, M d, Y').' ('.substr($schedule->start_time, 0, 5).' - '.substr($schedule->end_time, 0, 5).')',
                            ]);
                    })
                    ->required()
                    ->live()
                    ->afterStateHydrated(function (Set $set, $record) {
                        if ($record && $record->time_slot) {
                            $set('schedule_id', $record->time_slot->schedule_id);
                        }
                    })
                    ->afterStateUpdated(
                        fn(Set $set) =>
                        $set('time_slot_id', null)
                    )
                    ->disabled(fn ($record) => $record !== null),
                Select::make('time_slot_id')
                    ->label("Available Time Slots")
                    ->options(function (Get $get, $record) {

                        $scheduleId = $get('schedule_id');

                        if (!$scheduleId) {
                            return [];
                        }

                        $query = \App\Models\TimeSlot::query()
                            ->where('schedule_id', $scheduleId);

                        if ($record) {
                            $query->where(function ($q) use ($record) {
                                $q->where('status', TimeSlotStatus::AVAILABLE)
                                  ->orWhere('id', $record->time_slot_id);
                            });
                        } else {
                            $query->where('status', TimeSlotStatus::AVAILABLE);
                        }

                        return $query->get()
                            ->mapWithKeys(fn($slot) => [
                                $slot->id =>
                                $slot->start_time . ' - ' . $slot->end_time
                            ]);
                    })
                    ->searchable()
                    ->required()
                    ->disabled(fn ($record) => $record !== null),
                Section::make('Payment Information')
                    ->description('Provide payment details for this appointment.')
                    ->schema([
                        Select::make('payment_method')
                            ->label('Payment Method')
                            ->options(PaymentMethod::options())
                            ->live()
                            ->required(),
                        TextInput::make('payment_amount')
                            ->label('Amount')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('THB')
                            ->required(),
                        FileUpload::make('payment_screenshot')
                            ->label('Payslip Upload (Screenshot)')
                            ->image()
                            ->disk(Payment::RECEIPT_DISK)
                            ->directory('payments')
                            ->visibility('private')
                            ->required(fn (Get $get) => $get('payment_method') !== PaymentMethod::CASH->value),
                    ])
                    ->visible(fn ($livewire) => $livewire instanceof \Filament\Resources\Pages\CreateRecord),
                Section::make('Consultation & Prescription')
                    ->description('Record clinical findings, prescriptions, and manage appointment completion.')
                    ->schema([
                        Textarea::make('prescription')
                            ->label('Prescription / Clinical Notes')
                            ->rows(5)
                            ->placeholder('Enter prescription details, dosage, and patient advice...')
                            ->required(fn (Get $get) => $get('status') === AppointmentStatus::FINISHED->value)
                            ->disabled(function ($record) {
                                if ($record && in_array($record->status, [AppointmentStatus::FINISHED, AppointmentStatus::CANCELLED])) {
                                    return true;
                                }
                                $user = auth()->user();
                                if ($user->role === Role::DOCTOR) {
                                    return !$record || $record->doctor_id !== $user->doctor?->id;
                                }
                                return true; // Admins cannot edit prescription notes
                            })
                            ->dehydrated(fn ($component) => ! $component->isDisabled()),
                        Select::make('status')
                            ->label('Appointment Status')
                            ->options(fn ($record) => $record
                                ? collect([$record->status, ...$record->status->allowedTransitions()])
                                    ->mapWithKeys(fn (AppointmentStatus $status) => [$status->value => $status->label()])
                                    ->all()
                                : AppointmentStatus::options())
                            ->required()
                            ->disabled(function ($record) {
                                if ($record && in_array($record->status, [AppointmentStatus::FINISHED, AppointmentStatus::CANCELLED])) {
                                    return true;
                                }
                                $user = auth()->user();
                                if ($user->role === Role::DOCTOR) {
                                    return !$record || $record->doctor_id !== $user->doctor?->id;
                                }
                                return false; // Admins can change status
                            })
                            ->rules([
                                fn ($record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                                    if ($value === AppointmentStatus::CONFIRMED->value) {
                                        if ($record) {
                                            $payment = $record->payment;
                                            if (!$payment || $payment->status !== \App\Enums\PaymentStatus::PAID) {
                                                $fail('Appointment cannot be confirmed because payment status is not Paid.');
                                            }
                                        }
                                    }
                                }
                            ])
                            ->dehydrated(fn ($component) => ! $component->isDisabled()),
                    ])
                    ->visible(fn ($record) => $record !== null),
            ]);
    }

    private static function patientLabel(Patient $patient): string
    {
        $contact = $patient->user?->email ?? $patient->phone;

        return $contact ? "{$patient->display_name} ({$contact})" : $patient->display_name;
    }

    /**
     * @return array<int, string>
     */
    private static function searchDoctors(string $search): array
    {
        return Doctor::with('user')
            ->whereHas('user', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"))
            ->limit(50)
            ->get()
            ->pluck('user.name', 'id')
            ->all();
    }
}
