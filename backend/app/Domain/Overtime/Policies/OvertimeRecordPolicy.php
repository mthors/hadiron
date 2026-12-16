<?php

namespace App\Domain\Overtime\Policies;

use App\Domain\Overtime\Models\OvertimeRecord;
use App\Models\User;

class OvertimeRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'HR Administrator', 'Supervisor']);
    }

    public function view(User $user, OvertimeRecord $record): bool
    {
        $request = $record->overtimeRequest;

        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        if ($request === null) {
            return false;
        }

        if ($user->employee?->id === $request->employee_id) {
            return true;
        }

        return $this->isScopedSupervisor($user, $record);
    }

    public function verify(User $user, OvertimeRecord $record): bool
    {
        $request = $record->overtimeRequest;

        if ($request === null || $user->employee?->id === $request->employee_id) {
            return false;
        }

        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        return $this->isScopedSupervisor($user, $record);
    }

    private function isScopedSupervisor(User $user, OvertimeRecord $record): bool
    {
        if (! $user->hasRole('Supervisor') || $user->employee === null) {
            return false;
        }

        $employee = $record->overtimeRequest?->employee;

        if ($employee === null) {
            return false;
        }

        return $employee->supervisor_employee_id === $user->employee->id
            || ($employee->department !== null && $employee->department->supervisor_employee_id === $user->employee->id);
    }
}
