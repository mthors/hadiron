<?php

namespace App\Domain\Organization\Policies;

use App\Domain\Organization\Models\Position;
use App\Models\User;

class PositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function view(User $user, Position $position): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function update(User $user, Position $position): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function delete(User $user, Position $position): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }
}
