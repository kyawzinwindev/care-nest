<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PaymentApprovalService;
use App\Services\PaymentRefundService;
use App\Services\PaymentRejectionService;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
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
            ->modifyQueryUsing(fn ($query) => $query->with('appointment.patient.user'))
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
                    ->badge(),

                ImageColumn::make('screenshot')
                    ->label('Receipt')
                    ->state(fn (Payment $record) => $record->receiptUrl())
                    ->url(fn (Payment $record) => $record->receiptUrl(), shouldOpenInNewTab: true),

                TextColumn::make('paid_at')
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
                self::refundAction('refund_due', 'Money received, refund', PaymentStatus::PENDING, 'markDue')
                    ->modalDescription('Use this if the patient really paid before the appointment was cancelled.'),
                self::refundAction('refunded', 'Mark refunded', PaymentStatus::REFUND_DUE, 'markRefunded')
                    ->modalDescription('Confirm only after the money has been sent back to the patient.'),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function refundAction(string $name, string $label, PaymentStatus $from, string $method): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->visible(fn (Payment $record) => $record->status === $from
                && $record->appointment?->status === AppointmentStatus::CANCELLED)
            ->requiresConfirmation()
            ->action(function (Payment $record) use ($method) {
                try {
                    app(PaymentRefundService::class)->{$method}($record);
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title('Payment not updated')->body($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title('Payment: '.$record->status->label())->success()->send();
            });
    }
}
