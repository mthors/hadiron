<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Employees\Models\Employee;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EmployeeSchedule extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'employee_id',
        'shift_id',
        'work_location_id',
        'work_date',
        'schedule_status',
        'version',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'schedule_status' => ScheduleStatus::class,
            'version' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendanceEvents(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    public function attendanceRecord(): HasOne
    {
        return $this->hasOne(AttendanceRecord::class);
    }
}
