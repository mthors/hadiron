<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\Employee;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'status', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use HasUuids;
    use Notifiable;

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * @return array<int, string>
     */
    public function routeNotificationForPush(): array
    {
        $employee = $this->employee;

        if ($employee === null) {
            return [];
        }

        return $employee->devices()
            ->where('status', DeviceStatus::ACTIVE->value)
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->all();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status === 'active'
            && $this->hasAnyRole([
                'System Administrator',
                'Company Administrator',
                'HR Administrator',
            ]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
