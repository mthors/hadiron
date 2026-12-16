<?php

namespace App\Domain\Attendance\Enums;

enum AttendanceSource: string
{
    case MOBILE = 'MOBILE';
    case HR_MANUAL = 'HR_MANUAL';
}
