<?php

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Models\User;

class AttendanceAdjustmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'HR Administrator', 'Supervisor']);
    }

    public function view(User $user, AttendanceAdjustment $adjustment): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        return $this->isScopedSupervisor($user, $adjustment);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'HR Administrator', 'Supervisor']);
    }

    public function approve(User $user, AttendanceAdjustment $adjustment): bool
    {
        if ($adjustment->requested_by === $user->id) {
            return false;
        }

        if ($user->employee !== null && $adjustment->attendanceRecord?->employee_id === $user->employee->id) {
            return false;
        }

        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        return $this->isScopedSupervisor($user, $adjustment);
    }

    public function reject(User $user, AttendanceAdjustment $adjustment): bool
    {
        return $this->approve($user, $adjustment);
    }

    private function isScopedSupervisor(User $user, AttendanceAdjustment $adjustment): bool
    {
        if (! $user->hasRole('Supervisor') || $user->employee === null) {
            return false;
        }

        $employee = $adjustment->attendanceRecord?->employee;

        if ($employee === null) {
            return false;
        }

        return $employee->supervisor_employee_id === $user->employee->id
            || ($employee->department !== null && $employee->department->supervisor_employee_id === $user->employee->id);
    }
}
