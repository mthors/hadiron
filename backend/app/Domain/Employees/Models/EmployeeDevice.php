<?php

namespace App\Domain\Employees\Models;

use App\Domain\Employees\Enums\DeviceStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDevice extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'employee_id',
        'device_identifier',
        'platform',
        'device_name',
        'fcm_token',
        'status',
        'registered_at',
        'last_used_at',
        'approved_by',
        'approved_at',
        'revoked_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeviceStatus::class,
            'registered_at' => 'datetime',
            'last_used_at' => 'datetime',
            'approved_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
