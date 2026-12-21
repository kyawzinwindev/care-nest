<?php

namespace App\Filament\Resources\Appointments\Schemas;

use Filament\Infolists\Components\TextEntry;
use App\Models\Appointment;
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
                Section::make('Visit')
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible(fn ($record) => $record === null)
                    ->schema([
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
                                TextInput::make('phone')->tel()->required()->maxLength(30)
                                    ->live(onBlur: true)
                                    ->helperText(fn (?string $state) => self::sharedPhoneHint($state))
                                    ->rules([
                                        fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                                            if (Patient::where('phone', $value)->where('name', $get('name'))->whereDate('dob', $get('dob'))->exists()) {
                                                $fail('This patient is already on file. Close this window and choose them from the list.');
                                            }
                                        },
                                    ]),
                                DatePicker::make('dob')->label('Date of birth')->after('1900-01-01')->before('today')->required(),
                            ])
                            ->createOptionModalHeading('New walk-in patient (no account)')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Not listed? Use the plus button to add a walk-in patient.'),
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
                            ->afterStateUpdated(fn(Set $set) => [
                                $set('service_id', null),
                                $set('schedule_id', null),
                                $set('time_slot_id', null),
                            ]),
                        Select::make('service_id')
                            ->label('Treatment')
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
                            ->helperText('Choose a doctor first. Only treatments they offer are listed.')
                            ->disabled(fn (Get $get) => blank($get('doctor_id'))),
                        Select::make('schedule_id')
                            ->label('Date')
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
                            ->helperText('Holidays and leave are left out.')
                            ->disabled(fn (Get $get) => blank($get('doctor_id'))),
                        Select::make('time_slot_id')
                            ->label('Time')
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
                                        $slot->time_range
                                    ]);
                            })
                            ->searchable()
                            ->required()
                            ->helperText('Only free times are listed.')
                            ->disabled(fn (Get $get) => blank($get('schedule_id'))),
                    ]),

                Section::make('Visit')
                    ->description('To change the date or time, use Reschedule in the appointments list.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->visible(fn ($record) => $record !== null)
                    ->schema([
                        TextEntry::make('visit_patient')->label('Patient')->state(fn (Appointment $record) => self::patientLabel($record->patient)),
                        TextEntry::make('visit_doctor')->label('Doctor')->state(fn (Appointment $record) => $record->doctor->display_name),
                        TextEntry::make('visit_treatment')->label('Treatment')->state(fn (Appointment $record) => $record->service->name),
                        TextEntry::make('visit_time')->label('When')->state(fn (Appointment $record) => $record->time_slot->schedule->date->format('D, M d, Y').', '.$record->time_slot->time_range),
                        TextEntry::make('visit_branch')->label('Branch')->state(fn (Appointment $record) => $record->time_slot->schedule->branch?->name)->placeholder('None'),
                        TextEntry::make('visit_payment')->label('Payment')->badge()
                            ->state(fn (Appointment $record) => $record->payment?->status->label())
                            ->color(fn (Appointment $record) => $record->payment?->status->color())
                            ->placeholder('None'),
                    ]),

                Section::make('Payment')
                    ->description('Saving records the payment as received and confirms the visit.')
                    ->columns(2)
                    ->columnSpanFull()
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
                            ->maxValue(Payment::MAX_AMOUNT)
                            ->prefix('THB')
                            ->helperText('Filled in from the treatment price.')
                            ->required(),
                        FileUpload::make('payment_screenshot')
                            ->label('Receipt')
                            ->helperText('Not needed for cash.')
                            ->columnSpanFull()
                            ->image()
                            ->disk(Payment::RECEIPT_DISK)
                            ->directory('payments')
                            ->visibility('private')
                            ->required(fn (Get $get) => $get('payment_method') !== PaymentMethod::CASH->value),
                    ])
                    ->visible(fn ($livewire) => $livewire instanceof \Filament\Resources\Pages\CreateRecord),
                Section::make('Consultation & Prescription')
                    ->columnSpanFull()
                    ->description('Record clinical findings, prescriptions, and manage appointment completion.')
                    ->schema([
                        Textarea::make('prescription')
                            ->label('Prescription / Clinical Notes')
                            ->rows(5)
                            ->maxLength(10000)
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
                            ->helperText('A visit can be confirmed once its payment is approved. The doctor finishes it from the day of the visit, with notes. Finished and cancelled are final.')
                            ->options(fn ($record) => $record
                                ? collect([$record->status, ...self::possibleStatuses($record)])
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

    /**
     * @return array<int, AppointmentStatus>
     */
    private static function possibleStatuses(Appointment $appointment): array
    {
        $dayHasCome = $appointment->time_slot->schedule->date->format('Y-m-d') <= now(config('clinic.timezone'))->format('Y-m-d');

        // Finishing needs clinical notes, and only the doctor can write those.
        $canFinish = $dayHasCome && (auth()->user()->role === Role::DOCTOR || filled($appointment->prescription));

        return array_filter(
            $appointment->status->allowedTransitions(),
            fn (AppointmentStatus $status) => $status !== AppointmentStatus::FINISHED || $canFinish,
        );
    }

    /**
     * Families often share a phone, so this only informs.
     */
    private static function sharedPhoneHint(?string $phone): ?string
    {
        $names = filled($phone) ? Patient::with('user')->where('phone', $phone)->limit(3)->get()->pluck('display_name') : collect();

        return $names->isNotEmpty() ? 'Already used by '.$names->implode(', ').'.' : null;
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
