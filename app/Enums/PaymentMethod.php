<?php

namespace App\Enums;

use App\Support\DemoMode;

enum PaymentMethod: string
{
    case CARD = 'card';
    case QR = 'qr';
    case BANK_TRANSFER = 'bank_transfer';
    case CASH = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::CARD => 'Card',
            self::QR => 'PromptPay QR',
            self::BANK_TRANSFER => 'Bank transfer',
            self::CASH => 'Cash',
        };
    }

    /**
     * Methods a patient can use online, given the details the clinic has configured.
     *
     * @return array<string, string>
     */
    public static function onlineOptions(): array
    {
        if (DemoMode::active()) {
            return [self::QR->value => 'PromptPay QR (demo)'];
        }

        return collect([
            self::QR->value => config('clinic.payment.promptpay_id'),
            self::BANK_TRANSFER->value => config('clinic.payment.account_number'),
        ])
            ->filter()
            ->map(fn ($detail, string $method) => self::from($method)->label())
            ->all();
    }


    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn($case) => [
                $case->value => $case->label(),
            ])
            ->toArray();
    }
}

