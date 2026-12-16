<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\Employee;
use Illuminate\Support\Facades\DB;

class DeactivateEmployeeAction
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function execute(Employee $employee): Employee
    {
        return DB::transaction(function () use ($employee): Employee {
            $employee->loadMissing('user');

            if ($employee->user !== null) {
                $employee->user->update(['status' => 'inactive']);
                $employee->user->tokens()->delete();
            }

            $revokedDevices = $employee->devices()
                ->where('status', DeviceStatus::ACTIVE->value)
                ->update([
                    'status' => DeviceStatus::REVOKED->value,
                    'revoked_at' => now(),
                ]);

            $this->auditLogger->log(
                action: 'EMPLOYEE_DEACTIVATED',
                entityType: Employee::class,
                entityId: $employee->id,
                beforeValues: null,
                afterValues: [
                    'employment_status' => $employee->employment_status?->value,
                    'revoked_devices_count' => $revokedDevices,
                ],
            );

            return $employee->refresh();
        });
    }
}
