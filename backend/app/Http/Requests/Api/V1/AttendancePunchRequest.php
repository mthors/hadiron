<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class AttendancePunchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->employee !== null;
    }

    public function rules(): array
    {
        return [
            'selfie' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps_accuracy_meters' => ['required', 'numeric', 'min:0'],
            'idempotency_key' => ['required', 'string', 'max:255'],
            'challenge_nonce' => ['required', 'string', 'max:128'],
            'device_id' => ['required', 'uuid'],
            'schedule_id' => ['required', 'uuid'],
            'client_captured_at' => ['nullable', 'date'],
            'device_metadata' => ['nullable', 'array'],
        ];
    }
}
