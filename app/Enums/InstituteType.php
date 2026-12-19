<?php

namespace App\Enums;

enum InstituteType: string
{
    case Coaching = 'coaching';
    case School = 'school';
    case Library = 'library';
    case Gym = 'gym';

    public function label(): string
    {
        return match ($this) {
            self::Coaching => 'Coaching',
            self::School => 'School',
            self::Library => 'Library',
            self::Gym => 'Gym',
        };
    }
}
