<?php

namespace App\Domain\Scheduling\Policies;

use App\Domain\Scheduling\Models\Shift;
use App\Models\User;

class ShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function view(User $user, Shift $shift): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function update(User $user, Shift $shift): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function delete(User $user, Shift $shift): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }
}
