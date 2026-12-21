<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Payments\PaymentResource;
use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Filament\Resources\Appointments\AppointmentResource;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingAppointmentsWidget extends BaseWidget
{
    protected static ?string $heading = "Pending Appointments";
    
    protected static ?int $sort = 3;
    
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $user = auth()->user();

        $query = Appointment::query()
            ->where('appointments.status', AppointmentStatus::PENDING)
            ->with(['patient.user', 'doctor.user', 'service', 'time_slot.schedule', 'payment']);

        if ($user->role === Role::DOCTOR) {
            $query->where('appointments.doctor_id', $user->doctor?->id);
        }

        return $table
            // Soonest visit first.
            ->query($query
                ->join('time_slots', 'time_slots.id', '=', 'appointments.time_slot_id')
                ->join('schedules', 'schedules.id', '=', 'time_slots.schedule_id')
                ->orderBy('schedules.date')
                ->orderBy('time_slots.start_time')
                ->select('appointments.*'))
            ->recordUrl(fn (Appointment $record): string => AppointmentResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Nothing is waiting for review')
            ->columns([
                TextColumn::make('patient.display_name')->label('Patient')->weight('semibold'),
                TextColumn::make('time_slot.schedule.date')
                    ->label('Visit')
                    ->date('D, M j, Y')
                    ->description(fn (Appointment $record) => $record->time_slot->time_range),
                TextColumn::make('service.name')
                    ->label('Treatment')
                    ->description(fn (Appointment $record) => $record->doctor->display_name),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('payment')
                    ->label('Review payment')
                    ->icon('heroicon-m-banknotes')
                    ->visible(fn (Appointment $record) => $record->status === AppointmentStatus::PENDING
                        && $record->payment && auth()->user()->can('update', $record->payment))
                    ->url(fn (Appointment $record): string => PaymentResource::getUrl('view', ['record' => $record->payment])),
            ]);
    }
}
