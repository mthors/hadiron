<?php

namespace App\Domain\Overtime\Models;

use App\Domain\Employees\Models\EmployeeDevice;
use App\Domain\Overtime\Enums\OvertimeRecordStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OvertimeRecord extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'overtime_request_id',
        'actual_start_at',
        'actual_end_at',
        'start_device_id',
        'end_device_id',
        'start_evidence_metadata',
        'end_evidence_metadata',
        'actual_minutes',
        'verified_minutes',
        'verified_by',
        'verified_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'actual_start_at' => 'datetime',
            'actual_end_at' => 'datetime',
            'start_evidence_metadata' => 'array',
            'end_evidence_metadata' => 'array',
            'actual_minutes' => 'integer',
            'verified_minutes' => 'integer',
            'verified_at' => 'datetime',
            'status' => OvertimeRecordStatus::class,
        ];
    }

    public function overtimeRequest(): BelongsTo
    {
        return $this->belongsTo(OvertimeRequest::class);
    }

    public function startDevice(): BelongsTo
    {
        return $this->belongsTo(EmployeeDevice::class, 'start_device_id');
    }

    public function endDevice(): BelongsTo
    {
        return $this->belongsTo(EmployeeDevice::class, 'end_device_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
