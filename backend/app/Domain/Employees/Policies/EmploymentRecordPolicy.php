<?php

namespace App\Domain\Employees\Policies;

use App\Domain\Employees\Models\EmploymentRecord;
use App\Models\User;

class EmploymentRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'System Administrator',
            'HR Administrator',
        ]);
    }

    public function view(User $user, EmploymentRecord $employmentRecord): bool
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
            'HR Administrator',
        ]);
    }

    public function update(User $user, EmploymentRecord $employmentRecord): bool
    {
        return $user->hasAnyRole([
            'Company Administrator',
            'HR Administrator',
        ]);
    }

    public function delete(User $user, EmploymentRecord $employmentRecord): bool
    {
        return false;
    }

    public function viewSalary(User $user): bool
    {
        return $user->can('view_employee_salary');
    }

    public function manageSalary(User $user): bool
    {
        return $user->can('manage_employee_salary');
    }
}
