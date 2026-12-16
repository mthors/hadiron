<?php

namespace App\Domain\Employees\Enums;

enum DeviceStatus: string
{
    case ACTIVE = 'ACTIVE';
    case PENDING_APPROVAL = 'PENDING_APPROVAL';
    case REVOKED = 'REVOKED';

    public static function options(): array
    {
        return [
            self::ACTIVE->value => 'Active',
            self::PENDING_APPROVAL->value => 'Pending Approval',
            self::REVOKED->value => 'Revoked',
        ];
    }
}
