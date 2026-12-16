<?php

namespace App\Enums;

enum HousingCondition: string
{
    case LivingWithRelatives = 'living_with_relatives';
    case Rented = 'rented';
    case OwnedInadequate = 'owned_inadequate';
    case OwnedAdequate = 'owned_adequate';

    public function label(): string
    {
        return match ($this) {
            self::LivingWithRelatives => 'Menumpang keluarga',
            self::Rented => 'Kontrak / sewa',
            self::OwnedInadequate => 'Milik sendiri, tidak layak',
            self::OwnedAdequate => 'Milik sendiri, layak',
        };
    }
}
