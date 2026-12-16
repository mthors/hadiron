<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_number' => $this->employee_number,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'employment_status' => $this->employment_status?->value,
            'hire_date' => $this->hire_date?->toDateString(),
            'department' => $this->whenLoaded('department', fn () => $this->department?->only(['id', 'name', 'code'])),
            'position' => $this->whenLoaded('position', fn () => $this->position?->only(['id', 'name', 'code'])),
            'primary_work_location' => $this->whenLoaded('primaryWorkLocation', fn () => $this->primaryWorkLocation?->only(['id', 'name', 'address'])),
            'employment_records' => $this->whenLoaded('employmentRecords', fn () => $this->employmentRecords->map(
                fn ($record): array => [
                    'id' => $record->id,
                    'employment_type' => $record->employment_type,
                    'contract_number' => $record->contract_number,
                    'start_date' => $record->start_date?->toDateString(),
                    'end_date' => $record->end_date?->toDateString(),
                    'status' => $record->status,
                ]
            )->values()),
        ];
    }
}
