<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Filament\Resources\Payments\Actions\PaymentActions;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['appointment.patient.user', 'appointment.service', 'appointment.time_slot.schedule']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID'),
                TextColumn::make('appointment.patient.display_name')
                    ->label('Patient')
                    ->searchable(query: fn ($query, string $search) => $query
                        ->whereHas('appointment.patient', fn ($query) => $query->matching($search))),

                TextColumn::make('amount')
                    ->money('THB'),

                TextColumn::make('method')
                    ->formatStateUsing(fn (PaymentMethod $state) => $state->label())
                    ->color('gray'),

                ImageColumn::make('screenshot')
                    ->label('Receipt')
                    ->imageHeight(56)
                    ->placeholder('None')
                    ->state(fn (Payment $record) => $record->receiptUrl())
                    ->url(fn (Payment $record) => $record->receiptUrl(), shouldOpenInNewTab: true),

                TextColumn::make('paid_at')
                    ->label('Approved')
                    ->placeholder('Not yet')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->dateTime(timezone: config('clinic.timezone')),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                    ->color(fn (PaymentStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PaymentStatus::options()),
                SelectFilter::make('method')
                    ->options(PaymentMethod::options()),
            ])
            ->actions([
                ...PaymentActions::all(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
