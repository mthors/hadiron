<?php

namespace App\Domain\Employees\Policies;

use App\Domain\Employees\Models\EmployeeDevice;
use App\Models\User;

class EmployeeDevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
        ]);
    }

    public function view(User $user, EmployeeDevice $device): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
        ]);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
        ]);
    }

    public function update(User $user, EmployeeDevice $device): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
        ]);
    }

    public function approve(User $user, EmployeeDevice $device): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
        ]);
    }

    public function delete(User $user, EmployeeDevice $device): bool
    {
        return false;
    }
}
