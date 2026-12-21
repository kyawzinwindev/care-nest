<?php

namespace App\Filament\Resources\Services\Tables;

use App\Enums\Specialization;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\QueryException;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label('ID')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make("name")
                    ->searchable(),
                TextColumn::make("description")
                    ->limit(40)
                    ->tooltip(fn($state): string => $state)
                    ->searchable(),
                TextColumn::make('price')->money('THB')->sortable(),
                TextColumn::make("specialization")
                    ->label("Specialization")
                    ->formatStateUsing(fn($state) => $state?->label() ?? '')
                    ->searchable(),
                TextColumn::make("created_at")->dateTime(timezone: config('clinic.timezone'))->label('Added')->toggleable(isToggledHiddenByDefault: true)
            ])
            ->filters([
                SelectFilter::make('specialization')
                    ->options(Specialization::class)
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                ->successNotification(null)
                    ->action(function ($record) {
                        try {
                            $record->delete();

                            Notification::make()
                                ->title('Deleted successfully')
                                ->success()
                                ->send();
                        } catch (QueryException $e) {

                            Notification::make()
                                ->title('Cannot delete service')
                                ->body('It has appointments, so it must be kept for their records.')
                                ->danger()
                                ->send();
                        }
                    })
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
