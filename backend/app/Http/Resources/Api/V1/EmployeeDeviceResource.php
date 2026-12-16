<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeDeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'device_identifier' => $this->device_identifier,
            'platform' => $this->platform,
            'device_name' => $this->device_name,
            'status' => $this->status?->value,
            'registered_at' => $this->registered_at?->toIso8601String(),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'last_used_at' => $this->last_used_at?->toIso8601String(),
        ];
    }
}
