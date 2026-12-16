<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\Employee;
use Illuminate\Support\Facades\DB;

class DeactivateEmployeeAction
{
    public function execute(Employee $employee): Employee
    {
        return DB::transaction(function () use ($employee): Employee {
            $employee->loadMissing('user');

            if ($employee->user !== null) {
                $employee->user->update(['status' => 'inactive']);
                $employee->user->tokens()->delete();
            }

            $employee->devices()
                ->where('status', DeviceStatus::ACTIVE->value)
                ->update([
                    'status' => DeviceStatus::REVOKED->value,
                    'revoked_at' => now(),
                ]);

            return $employee->refresh();
        });
    }
}
