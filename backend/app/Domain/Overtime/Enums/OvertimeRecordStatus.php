<?php

namespace App\Domain\Overtime\Enums;

enum OvertimeRecordStatus: string
{
    case NOT_STARTED = 'NOT_STARTED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case COMPLETED = 'COMPLETED';
    case VERIFIED = 'VERIFIED';
    case REJECTED = 'REJECTED';

    public static function options(): array
    {
        return [
            self::NOT_STARTED->value => 'Not Started',
            self::IN_PROGRESS->value => 'In Progress',
            self::COMPLETED->value => 'Completed',
            self::VERIFIED->value => 'Verified',
            self::REJECTED->value => 'Rejected',
        ];
    }
}
