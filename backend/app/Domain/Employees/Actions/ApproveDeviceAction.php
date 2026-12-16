<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\EmployeeDevice;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ApproveDeviceAction
{
    public function execute(EmployeeDevice $device, User $approver): EmployeeDevice
    {
        return DB::transaction(function () use ($device, $approver): EmployeeDevice {
            EmployeeDevice::query()
                ->where('employee_id', $device->employee_id)
                ->where('id', '!=', $device->id)
                ->where('status', DeviceStatus::ACTIVE->value)
                ->update([
                    'status' => DeviceStatus::REVOKED->value,
                    'revoked_at' => now(),
                ]);

            $device->update([
                'status' => DeviceStatus::ACTIVE,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'revoked_at' => null,
                'rejection_reason' => null,
            ]);

            return $device->refresh();
        });
    }
}
