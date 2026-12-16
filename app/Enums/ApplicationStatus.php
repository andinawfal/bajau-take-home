<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case Revision = 'revision';
    case Verified = 'verified';
    case Recommended = 'recommended';
    case NotRecommended = 'not_recommended';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Menunggu Verifikasi',
            self::Revision => 'Perlu Revisi',
            self::Verified => 'Terverifikasi',
            self::Recommended => 'Direkomendasikan',
            self::NotRecommended => 'Tidak Direkomendasikan',
        };
    }

    public function isDecided(): bool
    {
        return in_array($this, [self::Recommended, self::NotRecommended], true);
    }

    public function isEditableByStudent(): bool
    {
        return $this === self::Revision;
    }
}
