<?php

namespace App\Enums;

enum RecommendationCategory: string
{
    case Priority = 'priority';
    case Considered = 'considered';
    case NotEligible = 'not_eligible';

    public function label(): string
    {
        return match ($this) {
            self::Priority => 'Prioritas',
            self::Considered => 'Dipertimbangkan',
            self::NotEligible => 'Belum Layak',
        };
    }
}
