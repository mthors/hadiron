<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OvertimeRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_schedule_id' => $this->employee_schedule_id,
            'requested_start_at' => $this->requested_start_at?->toIso8601String(),
            'requested_end_at' => $this->requested_end_at?->toIso8601String(),
            'requested_minutes' => $this->requested_minutes,
            'reason' => $this->reason,
            'status' => $this->status?->value,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'overtime_record' => $this->whenLoaded('overtimeRecord', function () {
                $record = $this->overtimeRecord;

                if ($record === null) {
                    return null;
                }

                return [
                    'id' => $record->id,
                    'status' => $record->status?->value,
                    'actual_start_at' => $record->actual_start_at?->toIso8601String(),
                    'actual_end_at' => $record->actual_end_at?->toIso8601String(),
                    'actual_minutes' => $record->actual_minutes,
                    'verified_minutes' => $record->verified_minutes,
                    'verified_at' => $record->verified_at?->toIso8601String(),
                ];
            }),
        ];
    }
}
