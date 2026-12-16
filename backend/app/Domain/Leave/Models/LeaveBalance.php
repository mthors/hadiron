<?php

namespace App\Domain\Leave\Models;

use App\Domain\Employees\Models\Employee;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'entitlement_days',
        'used_days',
        'available_days',
        'effective_year',
    ];

    protected function casts(): array
    {
        return [
            'entitlement_days' => 'decimal:2',
            'used_days' => 'decimal:2',
            'available_days' => 'decimal:2',
            'effective_year' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }
}
