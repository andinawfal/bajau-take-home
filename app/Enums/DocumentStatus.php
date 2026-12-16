<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Pending = 'pending';
    case Valid = 'valid';
    case Invalid = 'invalid';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pemeriksaan',
            self::Valid => 'Valid',
            self::Invalid => 'Tidak Valid',
        };
    }
}
