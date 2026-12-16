<?php

namespace App\Domain\Scheduling\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'break_duration_minutes',
        'grace_period_minutes',
        'required_work_minutes',
        'applicable_weekdays',
        'is_overnight',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'break_duration_minutes' => 'integer',
            'grace_period_minutes' => 'integer',
            'required_work_minutes' => 'integer',
            'applicable_weekdays' => 'array',
            'is_overnight' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EmployeeSchedule::class);
    }
}
