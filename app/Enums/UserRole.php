<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Operator = 'operator';
    case Assessor = 'assessor';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Siswa',
            self::Operator => 'Operator',
            self::Assessor => 'Asesor',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Student => 'student.dashboard',
            self::Operator => 'operator.dashboard',
            self::Assessor => 'assessor.dashboard',
        };
    }
}
