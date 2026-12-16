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

        if ($request->filled('fcm_token')) {
            $device->update(['fcm_token' => $request->string('fcm_token')->toString()]);
        }

        return $this->success(
            new EmployeeDeviceResource($device->refresh()),
            $device->status === DeviceStatus::ACTIVE
                ? 'Device registered and activated.'
                : 'Device registered and pending HR approval.',
            201,
        );
    }

    public function updateFcmToken(Request $request, string $deviceId): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'max:512'],
        ]);

        $device = $employee->devices()->where('id', $deviceId)->first();

        if ($device === null) {
            return $this->error('Device not found.', 404);
        }

        $device->update(['fcm_token' => $validated['fcm_token']]);

        return $this->success(new EmployeeDeviceResource($device->refresh()), 'FCM token updated.');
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
