<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_schedule_id' => $this->employee_schedule_id,
            'work_date' => $this->work_date?->toDateString(),
            'actual_clock_in_at' => $this->actual_clock_in_at?->toIso8601String(),
            'actual_clock_out_at' => $this->actual_clock_out_at?->toIso8601String(),
            'late_minutes' => $this->late_minutes,
            'early_departure_minutes' => $this->early_departure_minutes,
            'worked_minutes' => $this->worked_minutes,
            'attendance_status' => $this->attendance_status?->value,
            'last_calculated_at' => $this->last_calculated_at?->toIso8601String(),
        ];
    }
}
