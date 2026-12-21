<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')->label('ID'),
                TextEntry::make('appointment.patient.display_name')->label('Patient'),
                TextEntry::make('amount')->money('THB'),
                TextEntry::make('method')
                    ->label('Payment Method')
                    ->formatStateUsing(fn (PaymentMethod $state) => $state->label()),
                TextEntry::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                    ->color(fn (PaymentStatus $state) => $state->color()),
                TextEntry::make('paid_at')->label('Approved')->placeholder('Not yet')->dateTime(timezone: config('clinic.timezone')),
                ImageEntry::make('screenshot')
                    ->label('Receipt')
                    ->state(fn (Payment $record) => $record->receiptUrl())
                    ->url(fn (Payment $record) => $record->receiptUrl(), shouldOpenInNewTab: true)
                    ->imageHeight(400),
            ]);
    }
}
