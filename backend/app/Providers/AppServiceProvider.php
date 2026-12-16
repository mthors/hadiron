<?php

namespace App\Providers;

use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmployeeDevice;
use App\Domain\Employees\Models\EmploymentRecord;
use App\Domain\Employees\Policies\EmployeeDevicePolicy;
use App\Domain\Employees\Policies\EmployeePolicy;
use App\Domain\Employees\Policies\EmploymentRecordPolicy;
use App\Domain\Organization\Models\Company;
use App\Domain\Organization\Models\Department;
use App\Domain\Organization\Models\Holiday;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Organization\Policies\CompanyPolicy;
use App\Domain\Organization\Policies\DepartmentPolicy;
use App\Domain\Organization\Policies\HolidayPolicy;
use App\Domain\Organization\Policies\PositionPolicy;
use App\Domain\Organization\Policies\WorkLocationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Position::class, PositionPolicy::class);
        Gate::policy(WorkLocation::class, WorkLocationPolicy::class);
        Gate::policy(Holiday::class, HolidayPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(EmploymentRecord::class, EmploymentRecordPolicy::class);
        Gate::policy(EmployeeDevice::class, EmployeeDevicePolicy::class);

        Sanctum::authenticateAccessTokensUsing(
            static function (PersonalAccessToken $accessToken, bool $isValid): bool {
                if (! $isValid) {
                    return false;
                }

                $tokenable = $accessToken->tokenable;

                return $tokenable !== null && ($tokenable->status ?? null) === 'active';
            }
        );
    }
}
