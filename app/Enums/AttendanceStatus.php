<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Leave = 'leave';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
