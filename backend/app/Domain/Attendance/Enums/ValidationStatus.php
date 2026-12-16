<?php

namespace App\Domain\Attendance\Enums;

enum ValidationStatus: string
{
    case ACCEPTED = 'ACCEPTED';
    case ACCEPTED_FLAGGED = 'ACCEPTED_FLAGGED';
    case REJECTED = 'REJECTED';

    public function isAccepted(): bool
    {
        return in_array($this, [self::ACCEPTED, self::ACCEPTED_FLAGGED], true);
    }
}
