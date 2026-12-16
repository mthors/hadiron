<?php

namespace App\Providers;

use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Domain\Attendance\Models\AttendanceEvidence;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Attendance\Policies\AttendanceAdjustmentPolicy;
use App\Domain\Attendance\Policies\AttendanceEvidencePolicy;
use App\Domain\Attendance\Policies\AttendanceRecordPolicy;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Policies\AuditLogPolicy;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmployeeDevice;
use App\Domain\Employees\Models\EmploymentRecord;
use App\Domain\Employees\Observers\EmploymentRecordObserver;
use App\Domain\Employees\Policies\EmployeeDevicePolicy;
use App\Domain\Employees\Policies\EmployeePolicy;
use App\Domain\Employees\Policies\EmploymentRecordPolicy;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Leave\Policies\LeaveBalancePolicy;
use App\Domain\Leave\Policies\LeaveRequestPolicy;
use App\Domain\Leave\Policies\LeaveTypePolicy;
use App\Domain\Notifications\Contracts\PushNotificationDriverInterface;
use App\Domain\Notifications\Drivers\FcmPushDriver;
use App\Domain\Notifications\Drivers\NullPushDriver;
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
use App\Domain\Overtime\Models\OvertimeRecord;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Overtime\Policies\OvertimeRecordPolicy;
use App\Domain\Overtime\Policies\OvertimeRequestPolicy;
use App\Domain\Reporting\Models\ReportExport;
use App\Domain\Reporting\Policies\ReportExportPolicy;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Domain\Scheduling\Models\Shift;
use App\Domain\Scheduling\Policies\EmployeeSchedulePolicy;
use App\Domain\Scheduling\Policies\ShiftPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        $this->app->bind(PushNotificationDriverInterface::class, function () {
            $projectId = (string) config('services.fcm.project_id', '');
            $credentials = (string) config('services.fcm.credentials', '');

            if ($projectId !== '' && $credentials !== '') {
                return new FcmPushDriver($projectId, $credentials);
            }

            return new NullPushDriver();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Position::class, PositionPolicy::class);
        Gate::policy(WorkLocation::class, WorkLocationPolicy::class);
        Gate::policy(Holiday::class, HolidayPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(EmploymentRecord::class, EmploymentRecordPolicy::class);
        Gate::policy(EmployeeDevice::class, EmployeeDevicePolicy::class);
        Gate::policy(Shift::class, ShiftPolicy::class);
        Gate::policy(EmployeeSchedule::class, EmployeeSchedulePolicy::class);
        Gate::policy(AttendanceRecord::class, AttendanceRecordPolicy::class);
        Gate::policy(AttendanceEvidence::class, AttendanceEvidencePolicy::class);
        Gate::policy(AttendanceAdjustment::class, AttendanceAdjustmentPolicy::class);
        Gate::policy(LeaveType::class, LeaveTypePolicy::class);
        Gate::policy(LeaveBalance::class, LeaveBalancePolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(OvertimeRequest::class, OvertimeRequestPolicy::class);
        Gate::policy(OvertimeRecord::class, OvertimeRecordPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(ReportExport::class, ReportExportPolicy::class);

        EmploymentRecord::observe(EmploymentRecordObserver::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = strtolower((string) $request->input('identifier', $request->input('email', '')));

            return Limit::perMinute(5)->by($request->ip().'|'.$identifier);
        });

        RateLimiter::for('attendance-punch', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('server-info', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->ip());
        });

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
