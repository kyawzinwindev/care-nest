<?php

namespace App\Filament\Resources\Appointments\Tables;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Exceptions\BookingUnavailable;
use App\Models\Appointment;
use App\Models\Branch;
use App\Services\AppointmentRescheduleService;
use App\Services\DoctorAvailability;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use App\Enums\TimeSlotStatus;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\RestoreAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\QueryException;

class AppointmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['patient.user', 'time_slot.schedule.branch']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make("id", 'desc')->label("ID"),
                TextColumn::make("patient.display_name")
                    ->label("Patient"),
                TextColumn::make("doctor.user.name")
                    ->label("Doctor"),
                TextColumn::make("time_slot.schedule.date")
                    ->label("Schedule Date"),
                TextColumn::make('time_slot.schedule.branch.name')
                    ->label('Branch')
                    ->placeholder('None')
                    ->visible(fn () => Branch::exists()),
                TextColumn::make("service.name")
                    ->label("Service"),
                TextColumn::make("time_slot.start_time")->label("Start Time"),
                TextColumn::make("time_slot.end_time")->label("End Time"),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (AppointmentStatus $state): string => match ($state) {
                        AppointmentStatus::PENDING => 'warning',
                        AppointmentStatus::CONFIRMED => 'info',
                        AppointmentStatus::CANCELLED => 'danger',
                        AppointmentStatus::FINISHED => 'success',
                    }),
            ])
            ->filters([
                TrashedFilter::make()
                    ->label('Archived records')
                    ->visible(fn () => auth()->user()->isRoot()),

                SelectFilter::make("doctor")
                    ->visible(fn () => auth()->user()->role !== Role::DOCTOR)
                    ->relationship(
                        'doctor',
                        'id',
                        fn($query) => $query->with('user')
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn($record) => $record->user->name
                    )
                    ->searchable()
                    ->preload(),

                SelectFilter::make("patient")
                    ->relationship(
                        'patient',
                        'id',
                        fn ($query) => $query->with('user')->when(
                            auth()->user()->role === Role::DOCTOR,
                            fn ($query) => $query->whereHas(
                                'appointment',
                                fn ($query) => $query->where('doctor_id', auth()->user()->doctor?->id),
                            ),
                        )
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn ($record) => $record->display_name
                    )
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                EditAction::make(),
                Action::make('reschedule')
                    ->icon('heroicon-o-calendar')
                    ->visible(fn (Appointment $record): bool => in_array($record->status, [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED])
                        && auth()->user()->can('reschedule', $record))
                    ->schema([
                        Select::make('date')
                            ->options(fn (Appointment $record) => app(DoctorAvailability::class)
                                ->dates($record->doctor_id)
                                ->mapWithKeys(fn ($date) => [$date->format('Y-m-d') => $date->format('D, M d, Y')]))
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('time_slot_id', null))
                            ->required(),
                        Select::make('time_slot_id')
                            ->label('Time')
                            ->options(fn (Get $get, Appointment $record) => $get('date')
                                ? app(DoctorAvailability::class)
                                    ->slots($record->doctor_id, $get('date'))
                                    ->filter(fn ($slot) => $slot->isBookable())
                                    ->mapWithKeys(fn ($slot) => [$slot->id => substr($slot->start_time, 0, 5)])
                                : [])
                            ->required(),
                    ])
                    ->action(function (Appointment $record, array $data) {
                        try {
                            app(AppointmentRescheduleService::class)->reschedule($record, (int) $data['time_slot_id']);
                            Notification::make()->title('Appointment rescheduled')->success()->send();
                        } catch (BookingUnavailable $e) {
                            Notification::make()->title('Not rescheduled')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancel')
                    ->label('Cancel')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->requiresConfirmation()
                    ->visible(fn (\App\Models\Appointment $record): bool =>
                        in_array($record->status, [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED]) &&
                        auth()->user()->can('cancel', $record)
                    )
                    ->action(function (\App\Models\Appointment $record) {
                        try {
                            $service = app(\App\Services\AppointmentCancellationService::class);
                            $service->cancel($record);

                            Notification::make()
                                ->title('Appointment cancelled successfully.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error cancelling appointment')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                DeleteAction::make()
                    ->label('Archive')
                    ->modalDescription('The record is hidden, not erased, and can be restored.'),
                RestoreAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
