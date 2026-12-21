<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Services\PaymentApprovalService;
use App\Services\PaymentRejectionService;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use InvalidArgumentException;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID'),
                TextColumn::make('appointment.patient.user.name')
                    ->label('Patient')
                    ->searchable(),

                TextColumn::make('amount')
                    ->money('THB'),

                TextColumn::make('method')
                    ->badge(),

                ImageColumn::make('screenshot')
                    ->label('Receipt')
                    ->disk('public')
                    ->url(fn($record) => $record->screenshot ? '/storage/' . $record->screenshot : null, shouldOpenInNewTab: true),

                TextColumn::make('paid_at')
                    ->dateTime(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::PENDING => 'warning',
                        PaymentStatus::PAID => 'success',
                        PaymentStatus::FAILED => 'danger',
                        PaymentStatus::REJECTED => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PaymentStatus::options()),
                SelectFilter::make('method')
                    ->options(PaymentMethod::options()),
            ])
            ->actions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === PaymentStatus::PENDING
                        && $record->appointment?->status === AppointmentStatus::PENDING)
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        try {
                            app(PaymentApprovalService::class)->approve($record);
                        } catch (InvalidArgumentException $e) {
                            Notification::make()
                                ->title('Payment not approved')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Payment Approved')
                            ->body('The payment has been marked as Paid and the appointment is now Confirmed.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === PaymentStatus::PENDING)
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        try {
                            app(PaymentRejectionService::class)->reject($record);
                        } catch (InvalidArgumentException $e) {
                            Notification::make()
                                ->title('Payment not rejected')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Payment Rejected')
                            ->body('The payment has been rejected and its appointment is cancelled.')
                            ->danger()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
