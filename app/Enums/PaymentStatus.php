<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case FAILED = 'failed';
    case REJECTED = 'rejected';
    case REFUND_DUE = 'refund_due';
    case REFUNDED = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::PAID => 'Paid',
            self::FAILED => 'Failed',
            self::REJECTED => 'Rejected',
            self::REFUND_DUE => 'Refund due',
            self::REFUNDED => 'Refunded',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING, self::REFUND_DUE => 'warning',
            self::PAID => 'success',
            self::REFUNDED => 'gray',
            self::FAILED, self::REJECTED => 'danger',
        };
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
