<?php

namespace App\Domain\Audit\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_user_id',
        'action',
        'entity_type',
        'entity_id',
        'before_values',
        'after_values',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'before_values' => 'array',
            'after_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    public static function maskValuesFor(?User $user, ?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        if ($user !== null && $user->can('view_employee_salary')) {
            return $values;
        }

        return self::maskSalaryRecursive($values);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function maskSalaryRecursive(array $values): array
    {
        $masked = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && strtolower($key) === 'basic_salary') {
                $masked[$key] = '[RESTRICTED]';

                continue;
            }

            if (is_array($value)) {
                $masked[$key] = self::maskSalaryRecursive($value);

                continue;
            }

            $masked[$key] = $value;
        }

        return $masked;
    }
}
