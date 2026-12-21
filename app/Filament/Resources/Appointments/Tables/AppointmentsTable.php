<?php

namespace App\Filament\Resources\Appointments\Tables;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Enums\TimeSlotStatus;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\BulkActionGroup;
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
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make("id", 'desc')->label("ID"),
                TextColumn::make("patient.user.name")
                    ->label("Patient"),
                TextColumn::make("doctor.user.name")
                    ->label("Doctor"),
                TextColumn::make("time_slot.schedule.date")
                    ->label("Schedule Date"),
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
                        fn($record) => $record->user->name
                    )
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                EditAction::make(),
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
