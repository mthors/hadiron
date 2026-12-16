<?php

namespace App\Domain\Overtime\Policies;

use App\Domain\Overtime\Models\OvertimeRequest;
use App\Models\User;

class OvertimeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'HR Administrator', 'Supervisor']);
    }

    public function view(User $user, OvertimeRequest $overtimeRequest): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        if ($user->employee?->id === $overtimeRequest->employee_id) {
            return true;
        }

        return $this->isScopedSupervisor($user, $overtimeRequest);
    }

    public function cancel(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $user->employee?->id === $overtimeRequest->employee_id;
    }

    public function punch(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $user->employee?->id === $overtimeRequest->employee_id;
    }

    public function approve(User $user, OvertimeRequest $overtimeRequest): bool
    {
        if ($user->employee?->id === $overtimeRequest->employee_id) {
            return false;
        }

        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        return $this->isScopedSupervisor($user, $overtimeRequest);
    }

    public function reject(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $this->approve($user, $overtimeRequest);
    }

    private function isScopedSupervisor(User $user, OvertimeRequest $overtimeRequest): bool
    {
        if (! $user->hasRole('Supervisor') || $user->employee === null) {
            return false;
        }

        $employee = $overtimeRequest->employee;

        if ($employee === null) {
            return false;
        }

        return $employee->supervisor_employee_id === $user->employee->id
            || ($employee->department !== null && $employee->department->supervisor_employee_id === $user->employee->id);
    }
}
