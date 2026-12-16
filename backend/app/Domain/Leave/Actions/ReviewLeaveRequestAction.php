<?php

namespace App\Domain\Leave\Actions;

use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Audit\Enums\ApprovalActionType;
use App\Domain\Audit\Enums\ApprovalRequestType;
use App\Domain\Audit\Models\ApprovalAction;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Notifications\Notifications\LeaveReviewedNotification;
use App\Domain\Organization\Models\Holiday;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Models\User;
use Carbon\CarbonPeriod;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class ReviewLeaveRequestAction
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function approve(LeaveRequest $leaveRequest, User $approver, ?string $comments = null): LeaveRequest
    {
        $this->assertNotSelfApproval($leaveRequest, $approver);

        $updated = DB::transaction(function () use ($leaveRequest, $approver, $comments): LeaveRequest {
            $locked = LeaveRequest::query()
                ->where('id', $leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->loadMissing('leaveType');

            if (! in_array($locked->status, [LeaveRequestStatus::PENDING, LeaveRequestStatus::SUPERVISOR_APPROVED], true)) {
                throw new DomainException('Leave request cannot be approved in its current state.');
            }

            $previousStatus = $locked->status->value;
            $isFinalApprover = $approver->hasAnyRole(['Company Administrator', 'HR Administrator']);

            if (! $isFinalApprover) {
                if ($locked->status === LeaveRequestStatus::SUPERVISOR_APPROVED) {
                    throw new DomainException('Leave request is already supervisor-approved and awaits HR final approval.');
                }

                $locked->update(['status' => LeaveRequestStatus::SUPERVISOR_APPROVED]);

                ApprovalAction::create([
                    'request_type' => ApprovalRequestType::LEAVE_REQUEST,
                    'request_id' => $locked->id,
                    'approver_user_id' => $approver->id,
                    'action' => ApprovalActionType::APPROVED,
                    'comments' => $comments,
                    'acted_at' => now(),
                ]);

                $this->auditLogger->log(
                    action: 'LEAVE_REQUEST_SUPERVISOR_APPROVED',
                    entityType: LeaveRequest::class,
                    entityId: $locked->id,
                    beforeValues: ['status' => $previousStatus],
                    afterValues: ['status' => LeaveRequestStatus::SUPERVISOR_APPROVED->value],
                    actor: $approver,
                );

                return $locked->refresh();
            }

            if ($locked->leaveType->annual_entitlement !== null) {
                $balance = LeaveBalance::query()
                    ->where('employee_id', $locked->employee_id)
                    ->where('leave_type_id', $locked->leave_type_id)
                    ->where('effective_year', $locked->start_date->year)
                    ->lockForUpdate()
                    ->first();

                if ($balance === null || (float) $balance->available_days < (float) $locked->requested_days) {
                    throw new DomainException('Insufficient leave balance.');
                }

                $balance->update([
                    'used_days' => (float) $balance->used_days + (float) $locked->requested_days,
                    'available_days' => (float) $balance->available_days - (float) $locked->requested_days,
                ]);
            }

            $locked->update(['status' => LeaveRequestStatus::APPROVED]);

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::LEAVE_REQUEST,
                'request_id' => $locked->id,
                'approver_user_id' => $approver->id,
                'action' => ApprovalActionType::APPROVED,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $this->markAttendanceOnLeave($locked);

            $this->auditLogger->log(
                action: 'LEAVE_REQUEST_APPROVED',
                entityType: LeaveRequest::class,
                entityId: $locked->id,
                beforeValues: ['status' => $previousStatus],
                afterValues: ['status' => LeaveRequestStatus::APPROVED->value],
                actor: $approver,
            );

            return $locked->refresh();
        });

        $updated->loadMissing('employee.user');
        $updated->employee?->user?->notify(new LeaveReviewedNotification($updated));

        return $updated;
    }

    public function reject(LeaveRequest $leaveRequest, User $approver, ?string $comments = null): LeaveRequest
    {
        $this->assertNotSelfApproval($leaveRequest, $approver);

        $updated = DB::transaction(function () use ($leaveRequest, $approver, $comments): LeaveRequest {
            $locked = LeaveRequest::query()
                ->where('id', $leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [LeaveRequestStatus::PENDING, LeaveRequestStatus::SUPERVISOR_APPROVED], true)) {
                throw new DomainException('Leave request cannot be rejected in its current state.');
            }

            $previousStatus = $locked->status->value;
            $locked->update(['status' => LeaveRequestStatus::REJECTED]);

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::LEAVE_REQUEST,
                'request_id' => $locked->id,
                'approver_user_id' => $approver->id,
                'action' => ApprovalActionType::REJECTED,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'LEAVE_REQUEST_REJECTED',
                entityType: LeaveRequest::class,
                entityId: $locked->id,
                beforeValues: ['status' => $previousStatus],
                afterValues: ['status' => LeaveRequestStatus::REJECTED->value],
                actor: $approver,
            );

            return $locked->refresh();
        });

        $updated->loadMissing('employee.user');
        $updated->employee?->user?->notify(new LeaveReviewedNotification($updated));

        return $updated;
    }

    private function assertNotSelfApproval(LeaveRequest $leaveRequest, User $approver): void
    {
        if ($approver->employee?->id === $leaveRequest->employee_id) {
            throw new AuthorizationException('You cannot approve or reject your own leave request.');
        }
    }

    private function markAttendanceOnLeave(LeaveRequest $leaveRequest): void
    {
        $holidayDates = Holiday::query()
            ->whereBetween('holiday_date', [
                $leaveRequest->start_date->toDateString(),
                $leaveRequest->end_date->toDateString(),
            ])
            ->pluck('holiday_date')
            ->map(fn ($date): string => $date->toDateString())
            ->all();

        foreach (CarbonPeriod::create($leaveRequest->start_date->toDateString(), $leaveRequest->end_date->toDateString()) as $date) {
            $dateString = $date->toDateString();

            if (in_array($dateString, $holidayDates, true) || $date->isWeekend()) {
                continue;
            }

            $schedule = EmployeeSchedule::query()
                ->where('employee_id', $leaveRequest->employee_id)
                ->where('work_date', $dateString)
                ->first();

            $existing = AttendanceRecord::query()
                ->where('employee_id', $leaveRequest->employee_id)
                ->where('work_date', $dateString)
                ->first();

            $attributes = [
                'employee_schedule_id' => $schedule?->id,
                'attendance_status' => AttendanceStatus::ON_LEAVE,
                'calculation_version' => ($existing?->calculation_version ?? 0) + 1,
                'last_calculated_at' => now(),
            ];

            if ($existing !== null) {
                $existing->update($attributes);
            } else {
                AttendanceRecord::create([
                    'employee_id' => $leaveRequest->employee_id,
                    'work_date' => $dateString,
                    ...$attributes,
                ]);
            }
        }
    }
}
