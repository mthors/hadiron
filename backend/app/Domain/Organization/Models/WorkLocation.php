<?php

namespace App\Domain\Organization\Models;

use App\Domain\Employees\Models\Employee;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkLocation extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'name',
        'address',
        'latitude',
        'longitude',
        'geofence_radius_meters',
        'maximum_gps_accuracy_meters',
        'allow_low_accuracy_flag',
        'flagged_accuracy_ceiling_meters',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'geofence_radius_meters' => 'integer',
            'maximum_gps_accuracy_meters' => 'integer',
            'allow_low_accuracy_flag' => 'boolean',
            'flagged_accuracy_ceiling_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'primary_work_location_id');
    }
}
