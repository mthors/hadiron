<?php

namespace App\Domain\Audit\Enums;

enum ApprovalRequestType: string
{
    case LEAVE_REQUEST = 'LEAVE_REQUEST';
    case OVERTIME_REQUEST = 'OVERTIME_REQUEST';
    case ATTENDANCE_ADJUSTMENT = 'ATTENDANCE_ADJUSTMENT';
}
