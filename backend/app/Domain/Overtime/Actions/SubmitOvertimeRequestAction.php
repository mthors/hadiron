<?php

namespace App\Domain\Overtime\Actions;

use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Employees\Models\Employee;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class SubmitOvertimeRequestAction
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function execute(
        Employee $employee,
        CarbonImmutable $requestedStartAt,
        CarbonImmutable $requestedEndAt,
        string $reason,
        ?EmployeeSchedule $schedule = null,
    ): OvertimeRequest {
        if ($requestedEndAt->lte($requestedStartAt)) {
            throw new DomainException('Overtime end time must be after start time.');
        }

        if ($schedule !== null && $schedule->employee_id !== $employee->id) {
            throw new DomainException('Schedule does not belong to this employee.');
        }

        $requestedMinutes = (int) $requestedStartAt->diffInMinutes($requestedEndAt);

        if ($requestedMinutes <= 0) {
            throw new DomainException('Requested overtime duration must be positive.');
        }

        return DB::transaction(function () use (
            $employee,
            $schedule,
            $requestedStartAt,
            $requestedEndAt,
            $requestedMinutes,
            $reason,
        ): OvertimeRequest {
            $request = OvertimeRequest::create([
                'employee_id' => $employee->id,
                'employee_schedule_id' => $schedule?->id,
                'requested_start_at' => $requestedStartAt->utc(),
                'requested_end_at' => $requestedEndAt->utc(),
                'requested_minutes' => $requestedMinutes,
                'reason' => $reason,
                'status' => OvertimeRequestStatus::PENDING,
                'submitted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'OVERTIME_REQUEST_SUBMITTED',
                entityType: OvertimeRequest::class,
                entityId: $request->id,
                beforeValues: null,
                afterValues: [
                    'employee_id' => $employee->id,
                    'requested_minutes' => $requestedMinutes,
                    'status' => OvertimeRequestStatus::PENDING->value,
                ],
            );

            return $request;
        });
    }
}
