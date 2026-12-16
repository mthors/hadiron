<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class LeaveRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'leave_type' => $this->whenLoaded('leaveType', fn () => $this->leaveType?->only([
                'id',
                'name',
                'code',
                'is_paid',
                'requires_documentation',
            ])),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'requested_days' => (float) $this->requested_days,
            'reason' => $this->reason,
            'status' => $this->status?->value,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'attachment_url' => $this->attachment_path !== null
                ? URL::temporarySignedRoute(
                    'api.v1.leave.requests.attachment',
                    now()->addMinutes(5),
                    ['leaveRequest' => $this->id],
                )
                : null,
        ];
    }
}
