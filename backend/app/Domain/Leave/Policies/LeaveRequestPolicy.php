<?php

namespace App\Domain\Leave\Policies;

use App\Domain\Leave\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Company Administrator', 'HR Administrator', 'Supervisor']);
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        if ($user->employee?->id === $leaveRequest->employee_id) {
            return true;
        }

        return $this->isScopedSupervisor($user, $leaveRequest);
    }

    public function cancel(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->employee?->id === $leaveRequest->employee_id;
    }

    public function approve(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->employee?->id === $leaveRequest->employee_id) {
            return false;
        }

        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return true;
        }

        return $this->isScopedSupervisor($user, $leaveRequest);
    }

    public function reject(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->approve($user, $leaveRequest);
    }

    public function viewAttachment(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->view($user, $leaveRequest);
    }

    private function isScopedSupervisor(User $user, LeaveRequest $leaveRequest): bool
    {
        if (! $user->hasRole('Supervisor') || $user->employee === null) {
            return false;
        }

        $employee = $leaveRequest->employee;

        if ($employee === null) {
            return false;
        }

        return $employee->supervisor_employee_id === $user->employee->id
            || ($employee->department !== null && $employee->department->supervisor_employee_id === $user->employee->id);
    }
}
