<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Employees\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UpdateEmployeeAction
{
    public function __construct(
        private readonly DeactivateEmployeeAction $deactivateEmployeeAction,
    ) {}

    public function execute(
        Employee $employee,
        array $data,
        bool $createUserAccount = false,
        ?string $password = null,
    ): Employee {
        return DB::transaction(function () use ($employee, $data, $createUserAccount, $password): Employee {
            $status = $data['employment_status'] ?? $employee->employment_status;
            $statusEnum = $status instanceof EmploymentStatus
                ? $status
                : EmploymentStatus::from($status);

            if ($createUserAccount && $employee->user_id === null && empty($data['user_id'])) {
                $user = User::create([
                    'name' => trim(($data['first_name'] ?? $employee->first_name).' '.($data['last_name'] ?? $employee->last_name)),
                    'email' => $data['email'] ?? $employee->email,
                    'password' => Hash::make($password ?? Str::random(32)),
                    'status' => $statusEnum->isInactive() ? 'inactive' : 'active',
                ]);

                $user->assignRole('Employee');
                $data['user_id'] = $user->id;
            }

            $employee->update($data);
            $employee->refresh();

            if ($employee->employment_status->isInactive()) {
                return $this->deactivateEmployeeAction->execute($employee);
            }

            return $employee;
        });
    }
}
