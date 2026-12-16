<?php

namespace App\Domain\Leave\Enums;

enum LeaveRequestStatus: string
{
    case PENDING = 'PENDING';
    case SUPERVISOR_APPROVED = 'SUPERVISOR_APPROVED';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case CANCELLED = 'CANCELLED';

    public static function options(): array
    {
        return [
            self::PENDING->value => 'Pending',
            self::SUPERVISOR_APPROVED->value => 'Supervisor Approved',
            self::APPROVED->value => 'Approved',
            self::REJECTED->value => 'Rejected',
            self::CANCELLED->value => 'Cancelled',
        ];
    }
}
