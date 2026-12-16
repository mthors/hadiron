<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Employees\Models\Employee;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'employee_id',
        'employee_schedule_id',
        'work_date',
        'clock_in_event_id',
        'clock_out_event_id',
        'actual_clock_in_at',
        'actual_clock_out_at',
        'late_minutes',
        'early_departure_minutes',
        'worked_minutes',
        'attendance_status',
        'calculation_version',
        'last_calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'actual_clock_in_at' => 'datetime',
            'actual_clock_out_at' => 'datetime',
            'late_minutes' => 'integer',
            'early_departure_minutes' => 'integer',
            'worked_minutes' => 'integer',
            'attendance_status' => AttendanceStatus::class,
            'calculation_version' => 'integer',
            'last_calculated_at' => 'datetime',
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

    public function clockInEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'clock_in_event_id');
    }

    public function clockOutEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'clock_out_event_id');
    }
}
