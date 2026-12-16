<?php

namespace App\Domain\Employees\Policies;

use App\Domain\Employees\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
            'Supervisor',
        ]);
    }

    public function view(User $user, Employee $employee): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator'])) {
            return true;
        }

        if ($user->hasRole('Supervisor')) {
            $supervisorEmployee = $user->employee;

            if ($supervisorEmployee === null) {
                return false;
            }

            if ($employee->supervisor_employee_id === $supervisorEmployee->id) {
                return true;
            }

            return $employee->department !== null
                && $employee->department->supervisor_employee_id === $supervisorEmployee->id;
        }

        return $user->hasRole('Employee') && $employee->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
        ]);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
        ]);
    }

    public function delete(User $user, Employee $employee): bool
    {
        return false;
    }
}
