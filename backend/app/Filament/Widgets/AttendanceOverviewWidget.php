<?php

namespace App\Filament\Widgets;

use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\EmployeeDevice;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Organization\Models\Company;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AttendanceOverviewWidget extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            'Company Administrator',
            'HR Administrator',
            'Supervisor',
        ]);
    }

    protected function getStats(): array
    {
        $user = Auth::user();

        if ($user === null) {
            return [];
        }

        $timezone = Company::query()->value('timezone') ?? 'Asia/Jakarta';
        $today = CarbonImmutable::now($timezone)->toDateString();

        $attendanceCounts = AttendanceRecord::query()
            ->where('work_date', $today)
            ->whereHas('employee', fn (Builder $q) => $this->scopeEmployee($q, $user))
            ->selectRaw('attendance_status, count(*) as total')
            ->groupBy('attendance_status')
            ->pluck('total', 'attendance_status')
            ->all();

        $pendingLeaves = LeaveRequest::query()
            ->whereIn('status', [LeaveRequestStatus::PENDING->value, LeaveRequestStatus::SUPERVISOR_APPROVED->value])
            ->whereHas('employee', fn (Builder $q) => $this->scopeEmployee($q, $user))
            ->count();

        $pendingOvertimes = OvertimeRequest::query()
            ->where('status', OvertimeRequestStatus::PENDING->value)
            ->whereHas('employee', fn (Builder $q) => $this->scopeEmployee($q, $user))
            ->count();

        $pendingDevices = EmployeeDevice::query()
            ->where('status', DeviceStatus::PENDING_APPROVAL->value)
            ->whereHas('employee', fn (Builder $q) => $this->scopeEmployee($q, $user))
            ->count();

        return [
            Stat::make('Present Today', (int) ($attendanceCounts[AttendanceStatus::PRESENT->value] ?? 0)),
            Stat::make('Late Today', (int) ($attendanceCounts[AttendanceStatus::LATE->value] ?? 0)),
            Stat::make('Incomplete Today', (int) ($attendanceCounts[AttendanceStatus::INCOMPLETE->value] ?? 0)),
            Stat::make('Absent Today', (int) ($attendanceCounts[AttendanceStatus::ABSENT->value] ?? 0)),
            Stat::make('On Leave Today', (int) ($attendanceCounts[AttendanceStatus::ON_LEAVE->value] ?? 0)),
            Stat::make('Pending Leave Requests', $pendingLeaves),
            Stat::make('Pending Overtime Requests', $pendingOvertimes),
            Stat::make('Pending Device Approvals', $pendingDevices),
        ];
    }

    private function scopeEmployee(Builder $query, User $user): void
    {
        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return;
        }

        if ($user->hasRole('Supervisor') && $user->employee !== null) {
            $sup = $user->employee;

            $query->where(function (Builder $scoped) use ($sup): void {
                $scoped
                    ->where('supervisor_employee_id', $sup->id)
                    ->orWhereHas('department', fn (Builder $dept) => $dept->where('supervisor_employee_id', $sup->id));
            });

            return;
        }

        $query->whereRaw('1 = 0');
    }
}
