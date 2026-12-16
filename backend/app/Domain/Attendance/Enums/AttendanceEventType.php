<?php

namespace App\Domain\Attendance\Enums;

enum AttendanceEventType: string
{
    case CLOCK_IN = 'CLOCK_IN';
    case CLOCK_OUT = 'CLOCK_OUT';
}
