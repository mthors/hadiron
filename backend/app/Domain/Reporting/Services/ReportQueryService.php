<?php

namespace App\Domain\Reporting\Services;

use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Organization\Models\Company;
use App\Domain\Overtime\Models\OvertimeRecord;
use App\Domain\Reporting\Enums\ReportType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class ReportQueryService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    public function build(User $requester, ReportType $reportType, array $filters = []): array
    {
        $timezone = Company::query()->value('timezone') ?? 'Asia/Jakarta';
        $dateFrom = $filters['date_from'] ?? CarbonImmutable::now($timezone)->startOfMonth()->toDateString();
        $dateTo = $filters['date_to'] ?? CarbonImmutable::now($timezone)->toDateString();

        return match ($reportType) {
            ReportType::DAILY_ATTENDANCE,
            ReportType::MONTHLY_ATTENDANCE,
            ReportType::EMPLOYEE_HISTORY,
            ReportType::DEPARTMENT_ATTENDANCE => $this->buildAttendanceReport(
                $requester,
                $reportType,
                $dateFrom,
                $dateTo,
                $filters,
                $timezone,
            ),
            ReportType::LATE_ARRIVALS => $this->buildAttendanceReport(
                $requester,
                $reportType,
                $dateFrom,
                $dateTo,
                $filters,
                $timezone,
                AttendanceStatus::LATE,
            ),
            ReportType::ABSENCES => $this->buildAttendanceReport(
                $requester,
                $reportType,
                $dateFrom,
                $dateTo,
                $filters,
                $timezone,
                AttendanceStatus::ABSENT,
            ),
            ReportType::INCOMPLETE_ATTENDANCE => $this->buildAttendanceReport(
                $requester,
                $reportType,
                $dateFrom,
                $dateTo,
                $filters,
                $timezone,
                AttendanceStatus::INCOMPLETE,
            ),
            ReportType::LEAVE_REQUESTS => $this->buildLeaveRequestsReport($requester, $dateFrom, $dateTo, $filters),
            ReportType::LEAVE_BALANCES => $this->buildLeaveBalancesReport($requester, $filters),
            ReportType::OVERTIME_RECORDS => $this->buildOvertimeReport($requester, $dateFrom, $dateTo, $filters, $timezone),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function buildAttendanceReport(
        User $requester,
        ReportType $reportType,
        string $dateFrom,
        string $dateTo,
        array $filters,
        string $timezone,
        ?AttendanceStatus $statusFilter = null,
    ): array {
        $query = AttendanceRecord::query()
            ->with(['employee.department'])
            ->whereBetween('work_date', [$dateFrom, $dateTo]);

        if ($statusFilter !== null) {
            $query->where('attendance_status', $statusFilter->value);
        }

        $query->whereHas('employee', fn (Builder $empQuery) => $this->applyEmployeeScopeAndFilters($empQuery, $requester, $filters));

        $rows = $query->orderByDesc('work_date')->get()->map(function (AttendanceRecord $record) use ($timezone): array {
            return [
                $record->work_date->toDateString(),
                $record->employee?->employee_number ?? '',
                $record->employee?->full_name ?? '',
                $record->employee?->department?->name ?? '',
                $record->attendance_status?->value ?? '',
                $record->actual_clock_in_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i:s') ?? '-',
                $record->actual_clock_out_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i:s') ?? '-',
                $record->late_minutes,
                $record->worked_minutes,
            ];
        })->all();

        return [
            'title' => ReportType::options()[$reportType->value] ?? $reportType->value,
            'headings' => [
                'Work Date',
                'Employee #',
                'Employee Name',
                'Department',
                'Status',
                'Clock In ('.$timezone.')',
                'Clock Out ('.$timezone.')',
                'Late (min)',
                'Worked (min)',
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function buildLeaveRequestsReport(
        User $requester,
        string $dateFrom,
        string $dateTo,
        array $filters,
    ): array {
        $query = LeaveRequest::query()
            ->with(['employee.department', 'leaveType'])
            ->whereDate('start_date', '<=', $dateTo)
            ->whereDate('end_date', '>=', $dateFrom)
            ->whereHas('employee', fn (Builder $empQuery) => $this->applyEmployeeScopeAndFilters($empQuery, $requester, $filters));

        $rows = $query->orderByDesc('start_date')->get()->map(fn (LeaveRequest $req): array => [
            $req->employee?->employee_number ?? '',
            $req->employee?->full_name ?? '',
            $req->employee?->department?->name ?? '',
            $req->leaveType?->name ?? '',
            $req->start_date->toDateString(),
            $req->end_date->toDateString(),
            (float) $req->requested_days,
            $req->status?->value ?? '',
        ])->all();

        return [
            'title' => 'Leave Requests',
            'headings' => ['Employee #', 'Employee Name', 'Department', 'Leave Type', 'Start Date', 'End Date', 'Days', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function buildLeaveBalancesReport(User $requester, array $filters): array
    {
        $year = (int) ($filters['year'] ?? now()->year);

        $query = LeaveBalance::query()
            ->with(['employee.department', 'leaveType'])
            ->where('effective_year', $year)
            ->whereHas('employee', fn (Builder $empQuery) => $this->applyEmployeeScopeAndFilters($empQuery, $requester, $filters));

        $rows = $query->get()->map(fn (LeaveBalance $bal): array => [
            $bal->effective_year,
            $bal->employee?->employee_number ?? '',
            $bal->employee?->full_name ?? '',
            $bal->employee?->department?->name ?? '',
            $bal->leaveType?->name ?? '',
            (float) $bal->entitlement_days,
            (float) $bal->used_days,
            (float) $bal->available_days,
        ])->all();

        return [
            'title' => 'Leave Balances',
            'headings' => ['Year', 'Employee #', 'Employee Name', 'Department', 'Leave Type', 'Entitlement', 'Used', 'Available'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function buildOvertimeReport(
        User $requester,
        string $dateFrom,
        string $dateTo,
        array $filters,
        string $timezone,
    ): array {
        $query = OvertimeRecord::query()
            ->with(['overtimeRequest.employee.department'])
            ->whereHas('overtimeRequest', function (Builder $reqQuery) use ($requester, $dateFrom, $dateTo, $filters): void {
                $reqQuery
                    ->whereDate('requested_start_at', '>=', $dateFrom)
                    ->whereDate('requested_start_at', '<=', $dateTo)
                    ->whereHas('employee', fn (Builder $empQuery) => $this->applyEmployeeScopeAndFilters($empQuery, $requester, $filters));
            });

        $rows = $query->get()->map(function (OvertimeRecord $rec) use ($timezone): array {
            $req = $rec->overtimeRequest;

            return [
                $req?->employee?->employee_number ?? '',
                $req?->employee?->full_name ?? '',
                $req?->employee?->department?->name ?? '',
                $req?->requested_start_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i') ?? '-',
                $req?->requested_minutes ?? 0,
                $rec->actual_minutes,
                $rec->verified_minutes ?? '-',
                $rec->status?->value ?? '',
            ];
        })->all();

        return [
            'title' => 'Overtime Records',
            'headings' => ['Employee #', 'Employee Name', 'Department', 'Requested Start', 'Planned (m)', 'Actual (m)', 'Verified (m)', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyEmployeeScopeAndFilters(Builder $empQuery, User $requester, array $filters): void
    {
        if ($requester->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            // Company-wide access
        } elseif ($requester->hasRole('Supervisor') && $requester->employee !== null) {
            $supervisorEmployee = $requester->employee;

            $empQuery->where(function (Builder $scoped) use ($supervisorEmployee): void {
                $scoped
                    ->where('supervisor_employee_id', $supervisorEmployee->id)
                    ->orWhereHas('department', function (Builder $deptQuery) use ($supervisorEmployee): void {
                        $deptQuery->where('supervisor_employee_id', $supervisorEmployee->id);
                    });
            });
        } else {
            $empQuery->whereRaw('1 = 0');

            return;
        }

        if (! empty($filters['department_id'])) {
            $empQuery->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['employee_id'])) {
            $empQuery->where('id', $filters['employee_id']);
        }
    }
}
