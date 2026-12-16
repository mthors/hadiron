<?php

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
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

    public function view(User $user, AttendanceRecord $record): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator'])) {
            return true;
        }

        $employee = $record->employee;

        if ($user->hasRole('Supervisor') && $user->employee !== null) {
            return $employee->supervisor_employee_id === $user->employee->id
                || ($employee->department !== null && $employee->department->supervisor_employee_id === $user->employee->id);
        }

        return $user->hasRole('Employee') && $employee->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AttendanceRecord $record): bool
    {
        return false;
    }

    public function delete(User $user, AttendanceRecord $record): bool
    {
        return false;
    }

    public function logManual(User $user, AttendanceRecord $record): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        if ($user->hasRole('Supervisor') && $user->employee !== null) {
            $employee = $record->employee;

            return $employee->supervisor_employee_id === $user->employee->id
                || ($employee->department !== null && $employee->department->supervisor_employee_id === $user->employee->id);
        }

        return false;
    }
}
