<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Employees\Actions\RegisterDeviceAction;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Http\Requests\Api\V1\RegisterDeviceRequest;
use App\Http\Resources\Api\V1\EmployeeDeviceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $devices = $employee->devices()->orderByDesc('registered_at')->get();

        return $this->success(EmployeeDeviceResource::collection($devices));
    }

    public function register(
        RegisterDeviceRequest $request,
        RegisterDeviceAction $action,
    ): JsonResponse {
        $employee = $request->user()->employee;

        $device = $action->execute(
            employee: $employee,
            deviceIdentifier: $request->string('device_identifier')->toString(),
            platform: $request->string('platform')->toString(),
            deviceName: $request->string('device_name')->toString(),
        );

        return $this->success(
            new EmployeeDeviceResource($device),
            $device->status === DeviceStatus::ACTIVE
                ? 'Device registered and activated.'
                : 'Device registered and pending HR approval.',
            201,
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $device = $employee->devices()->where('id', $id)->first();

        if ($device === null) {
            return $this->error('Device not found.', 404);
        }

        $device->update([
            'status' => DeviceStatus::REVOKED,
            'revoked_at' => now(),
        ]);

        return $this->success(new EmployeeDeviceResource($device->refresh()), 'Device revoked.');
    }
}
