<?php

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\AttendanceEvidence;
use App\Models\User;

class AttendanceEvidencePolicy
{
    public function view(User $user, AttendanceEvidence $evidence): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        $employee = $evidence->attendanceEvent?->employee;

        if ($employee === null) {
            return false;
        }

        if ($user->hasRole('Supervisor') && $user->employee !== null) {
            return $employee->supervisor_employee_id === $user->employee->id
                || ($employee->department !== null && $employee->department->supervisor_employee_id === $user->employee->id);
        }

        return $user->hasRole('Employee') && $employee->user_id === $user->id;
    }
}
