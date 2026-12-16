<?php

namespace App\Domain\Leave\Policies;

use App\Domain\Leave\Models\LeaveType;
use App\Models\User;

class LeaveTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function view(User $user, LeaveType $leaveType): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function update(User $user, LeaveType $leaveType): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function delete(User $user, LeaveType $leaveType): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }
}
