<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmployeeDevice;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttendanceEvent extends Model
{
    use HasFactory;
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'employee_id',
        'employee_schedule_id',
        'work_location_id',
        'device_id',
        'event_type',
        'source',
        'server_recorded_at',
        'client_captured_at',
        'latitude',
        'longitude',
        'gps_accuracy_meters',
        'calculated_distance_meters',
        'idempotency_key',
        'validation_status',
        'rejection_reason',
        'device_metadata',
        'recorded_by_user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => AttendanceEventType::class,
            'source' => AttendanceSource::class,
            'validation_status' => ValidationStatus::class,
            'server_recorded_at' => 'datetime',
            'client_captured_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'gps_accuracy_meters' => 'decimal:2',
            'calculated_distance_meters' => 'decimal:2',
            'device_metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EmployeeSchedule::class, 'employee_schedule_id');
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(EmployeeDevice::class, 'device_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function evidence(): HasOne
    {
        return $this->hasOne(AttendanceEvidence::class);
    }
}
