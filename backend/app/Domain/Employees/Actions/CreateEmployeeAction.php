<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Employees\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateEmployeeAction
{
    public function __construct(
        private readonly DeactivateEmployeeAction $deactivateEmployeeAction,
    ) {}

    public function execute(
        array $data,
        bool $createUserAccount = false,
        ?string $password = null,
    ): Employee {
        return DB::transaction(function () use ($data, $createUserAccount, $password): Employee {
            $status = $data['employment_status'] ?? EmploymentStatus::ACTIVE->value;
            $statusEnum = $status instanceof EmploymentStatus
                ? $status
                : EmploymentStatus::from($status);

            if ($createUserAccount && empty($data['user_id'])) {
                $user = User::create([
                    'name' => trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? '')),
                    'email' => $data['email'],
                    'password' => Hash::make($password ?? Str::random(32)),
                    'status' => $statusEnum->isInactive() ? 'inactive' : 'active',
                ]);

                $user->assignRole('Employee');
                $data['user_id'] = $user->id;
            }

            $employee = Employee::create($data);

            if ($statusEnum->isInactive()) {
                $this->deactivateEmployeeAction->execute($employee);
            }

            return $employee->refresh();
        });
    }
}
