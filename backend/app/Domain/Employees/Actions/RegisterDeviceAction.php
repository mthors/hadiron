<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmployeeDevice;
use Illuminate\Support\Facades\DB;

class RegisterDeviceAction
{
    public function execute(
        Employee $employee,
        string $deviceIdentifier,
        string $platform,
        string $deviceName,
    ): EmployeeDevice {
        return DB::transaction(function () use ($employee, $deviceIdentifier, $platform, $deviceName): EmployeeDevice {
            $existingActive = $employee->devices()
                ->where('device_identifier', $deviceIdentifier)
                ->where('status', DeviceStatus::ACTIVE->value)
                ->first();

            if ($existingActive !== null) {
                $existingActive->update([
                    'platform' => $platform,
                    'device_name' => $deviceName,
                    'last_used_at' => now(),
                ]);

                return $existingActive->refresh();
            }

            $hasActiveDevice = $employee->devices()
                ->where('status', DeviceStatus::ACTIVE->value)
                ->exists();

            $now = now();

            return $employee->devices()->create([
                'device_identifier' => $deviceIdentifier,
                'platform' => $platform,
                'device_name' => $deviceName,
                'status' => $hasActiveDevice ? DeviceStatus::PENDING_APPROVAL : DeviceStatus::ACTIVE,
                'registered_at' => $now,
                'approved_at' => $hasActiveDevice ? null : $now,
            ]);
        });
    }
}
