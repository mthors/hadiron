<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work_date' => $this->work_date?->toDateString(),
            'schedule_status' => $this->schedule_status?->value,
            'shift' => $this->whenLoaded('shift', fn () => $this->shift?->only([
                'id',
                'name',
                'start_time',
                'end_time',
                'break_duration_minutes',
                'grace_period_minutes',
                'is_overnight',
            ])),
            'work_location' => $this->whenLoaded('workLocation', fn () => $this->workLocation?->only([
                'id',
                'name',
                'address',
                'latitude',
                'longitude',
                'geofence_radius_meters',
            ])),
        ];
    }
}
