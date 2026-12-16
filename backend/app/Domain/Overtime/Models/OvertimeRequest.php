<?php

namespace App\Domain\Overtime\Models;

use App\Domain\Employees\Models\Employee;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OvertimeRequest extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'employee_id',
        'employee_schedule_id',
        'requested_start_at',
        'requested_end_at',
        'requested_minutes',
        'reason',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_start_at' => 'datetime',
            'requested_end_at' => 'datetime',
            'requested_minutes' => 'integer',
            'status' => OvertimeRequestStatus::class,
            'submitted_at' => 'datetime',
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

    public function overtimeRecord(): HasOne
    {
        return $this->hasOne(OvertimeRecord::class);
    }
}
