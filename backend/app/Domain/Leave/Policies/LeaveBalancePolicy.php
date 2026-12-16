<?php

namespace App\Domain\Leave\Policies;

use App\Domain\Leave\Models\LeaveBalance;
use App\Models\User;

class LeaveBalancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'HR Administrator']);
    }

    public function view(User $user, LeaveBalance $balance): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        return $user->employee?->id === $balance->employee_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'HR Administrator']);
    }

    public function update(User $user, LeaveBalance $balance): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'HR Administrator']);
    }

    public function delete(User $user, LeaveBalance $balance): bool
    {
        return false;
    }
}
