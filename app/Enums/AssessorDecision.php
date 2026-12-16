<?php

namespace App\Enums;

enum AssessorDecision: string
{
    case Recommended = 'recommended';
    case NotRecommended = 'not_recommended';

    public function label(): string
    {
        return match ($this) {
            self::Recommended => 'Lanjut Survei',
            self::NotRecommended => 'Tidak Lanjut Survei',
        };
    }

    public function recommendationLabel(): string
    {
        return match ($this) {
            self::Recommended => 'Direkomendasikan Lanjut Survei',
            self::NotRecommended => 'Tidak Direkomendasikan',
        };
    }
}
