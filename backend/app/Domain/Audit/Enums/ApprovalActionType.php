<?php

namespace App\Domain\Audit\Enums;

enum ApprovalActionType: string
{
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case VERIFIED = 'VERIFIED';
    case CANCELLED = 'CANCELLED';
}
