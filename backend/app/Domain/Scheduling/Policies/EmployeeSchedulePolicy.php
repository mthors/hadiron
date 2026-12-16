<?php

namespace App\Domain\Scheduling\Policies;

use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Models\User;

class EmployeeSchedulePolicy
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

    public function view(User $user, EmployeeSchedule $schedule): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator'])) {
            return true;
        }

        if ($user->hasRole('Supervisor') && $user->employee !== null) {
            $employee = $schedule->employee;

            return $employee->supervisor_employee_id === $user->employee->id
                || ($employee->department !== null && $employee->department->supervisor_employee_id === $user->employee->id);
        }

        return $user->hasRole('Employee') && $schedule->employee->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function update(User $user, EmployeeSchedule $schedule): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }

    public function delete(User $user, EmployeeSchedule $schedule): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator']);
    }
}
