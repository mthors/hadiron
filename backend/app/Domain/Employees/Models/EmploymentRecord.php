<?php

namespace App\Domain\Employees\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmploymentRecord extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'employee_id',
        'employment_type',
        'contract_number',
        'start_date',
        'end_date',
        'basic_salary',
        'status',
        'notes',
    ];

    /**
     * Hide basic_salary by default so it is never accidentally serialized.
     *
     * @var list<string>
     */
    protected $hidden = [
        'basic_salary',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'basic_salary' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
