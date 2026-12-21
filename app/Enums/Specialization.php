<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Specialization: string implements HasLabel
{
    case CARDIOLOGY = 'cardiology';
    case DERMATOLOGY = 'dermatology';
    case PEDIATRICS = 'pediatrics';
    case GENERAL_MEDICINE = 'general_medicine';
    case NEUROLOGY = 'neurology';
    case ORTHOPEDICS = 'orthopedics';
    case GYNECOLOGY = 'gynecology';
    case OPHTHALMOLOGY = 'ophthalmology';

    public function label(): string
    {
        return match ($this) {
            self::CARDIOLOGY => 'Cardiology',
            self::DERMATOLOGY => 'Dermatology',
            self::PEDIATRICS => 'Pediatrics',
            self::GENERAL_MEDICINE => 'General Medicine',
            self::NEUROLOGY => 'Neurology',
            self::ORTHOPEDICS => 'Orthopedics',
            self::GYNECOLOGY => 'Gynecology',
            self::OPHTHALMOLOGY => 'Ophthalmology',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function icon(): string
    {
        return match ($this) {
            self::CARDIOLOGY => 'heroicon-o-heart',
            self::DERMATOLOGY => 'heroicon-o-sparkles',
            self::PEDIATRICS => 'heroicon-o-face-smile',
            self::GENERAL_MEDICINE => 'heroicon-o-clipboard-document-check',
            self::NEUROLOGY => 'heroicon-o-bolt',
            self::ORTHOPEDICS => 'heroicon-o-hand-raised',
            self::GYNECOLOGY => 'heroicon-o-user',
            self::OPHTHALMOLOGY => 'heroicon-o-eye',
        };
    }

    public function summary(): string
    {
        return match ($this) {
            self::CARDIOLOGY => 'Heart and circulation',
            self::DERMATOLOGY => 'Skin, hair and nails',
            self::PEDIATRICS => 'Babies, children and teenagers',
            self::GENERAL_MEDICINE => 'Checkups and everyday health',
            self::NEUROLOGY => 'Brain and nerves',
            self::ORTHOPEDICS => 'Bones, joints and muscles',
            self::GYNECOLOGY => "Women's health and pregnancy",
            self::OPHTHALMOLOGY => 'Eyes and vision',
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
