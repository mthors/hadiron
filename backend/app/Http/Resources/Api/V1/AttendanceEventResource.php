<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class AttendanceEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_schedule_id' => $this->employee_schedule_id,
            'work_location_id' => $this->work_location_id,
            'device_id' => $this->device_id,
            'event_type' => $this->event_type?->value,
            'source' => $this->source?->value,
            'server_recorded_at' => $this->server_recorded_at?->toIso8601String(),
            'client_captured_at' => $this->client_captured_at?->toIso8601String(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'gps_accuracy_meters' => $this->gps_accuracy_meters,
            'calculated_distance_meters' => $this->calculated_distance_meters,
            'idempotency_key' => $this->idempotency_key,
            'validation_status' => $this->validation_status?->value,
            'rejection_reason' => $this->rejection_reason,
            'evidence_url' => $this->whenLoaded('evidence', function () {
                if ($this->evidence === null) {
                    return null;
                }

                return URL::temporarySignedRoute(
                    'api.v1.evidence.view',
                    now()->addMinutes(5),
                    ['evidence' => $this->evidence->id],
                );
            }),
        ];
    }
}
