<?php

namespace App\Filament\Resources\Schedules\Tables;

use App\Enums\TimeSlotStatus;
use App\Models\Schedule;
use App\Models\Branch;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SchedulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['doctor.user', 'branch'])
                ->withCount(['time_slots', 'time_slots as free_slots_count' => fn ($query) => $query->where('status', TimeSlotStatus::AVAILABLE)]))
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('doctor.display_name')->label('Doctor')->weight('semibold'),
                TextColumn::make('branch.name')
                    ->placeholder('None')
                    ->visible(fn () => Branch::exists()),
                TextColumn::make('date')->date('D, M j, Y')->sortable(),
                TextColumn::make('start_time')
                    ->label('Hours')
                    ->formatStateUsing(fn (Schedule $record) => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                TextColumn::make('slot_duration_minutes')->label('Visit length')->suffix(' min'),
                TextColumn::make('free_slots_count')
                    ->label('Free times')
                    ->formatStateUsing(fn (Schedule $record) => "{$record->free_slots_count} of {$record->time_slots_count}"),
            ])
            ->filters([
                SelectFilter::make("doctor")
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

                Filter::make('date')
                    ->form([
                        DatePicker::make('date'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when(
                                $data['date'],
                                fn($query, $date) => $query->whereDate('date', $date)
                            );
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->visible(fn ($record) => ! $record->hasAppointments()),
                DeleteAction::make()
                ->successNotification(null)
                    ->action(function ($record) {
                        if ($record->delete()) {
                            Notification::make()
                                ->title('Deleted successfully')
                                ->success()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Cannot delete schedule')
                            ->body('It has appointments, including past or cancelled ones. Mark individual slots as unavailable instead.')
                            ->danger()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
