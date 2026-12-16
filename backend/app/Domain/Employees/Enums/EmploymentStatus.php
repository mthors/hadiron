<?php

namespace App\Domain\Employees\Enums;

enum EmploymentStatus: string
{
    case ACTIVE = 'ACTIVE';
    case PROBATION = 'PROBATION';
    case ON_LEAVE = 'ON_LEAVE';
    case SUSPENDED = 'SUSPENDED';
    case RESIGNED = 'RESIGNED';
    case TERMINATED = 'TERMINATED';

    public function isInactive(): bool
    {
        return in_array($this, [
            self::SUSPENDED,
            self::RESIGNED,
            self::TERMINATED,
        ], true);
    }

    public static function options(): array
    {
        return [
            self::ACTIVE->value => 'Active',
            self::PROBATION->value => 'Probation',
            self::ON_LEAVE->value => 'On Leave',
            self::SUSPENDED->value => 'Suspended',
            self::RESIGNED->value => 'Resigned',
            self::TERMINATED->value => 'Terminated',
        ];
    }
}
