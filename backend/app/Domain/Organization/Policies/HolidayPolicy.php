<?php

namespace App\Domain\Organization\Policies;

use App\Domain\Organization\Models\Holiday;
use App\Models\User;

class HolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function view(User $user, Holiday $holiday): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function update(User $user, Holiday $holiday): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function delete(User $user, Holiday $holiday): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }
}
