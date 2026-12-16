<?php

namespace App\Domain\Attendance\Enums;

enum AttendanceStatus: string
{
    case PRESENT = 'PRESENT';
    case LATE = 'LATE';
    case EARLY_DEPARTURE = 'EARLY_DEPARTURE';
    case ABSENT = 'ABSENT';
    case INCOMPLETE = 'INCOMPLETE';
    case ON_LEAVE = 'ON_LEAVE';
    case HOLIDAY = 'HOLIDAY';
    case REST_DAY = 'REST_DAY';
}
