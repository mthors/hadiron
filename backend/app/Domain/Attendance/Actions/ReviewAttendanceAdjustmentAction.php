<?php

namespace App\Domain\Attendance\Actions;

use App\Domain\Attendance\Enums\AdjustmentStatus;
use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Domain\Audit\Enums\ApprovalActionType;
use App\Domain\Audit\Enums\ApprovalRequestType;
use App\Domain\Audit\Models\ApprovalAction;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class ReviewAttendanceAdjustmentAction
{
    public function __construct(
        private readonly RecalculateAttendanceRecordAction $recalculateAction,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function approve(
        AttendanceAdjustment $adjustment,
        User $reviewer,
        ?string $comments = null,
    ): AttendanceAdjustment {
        $this->assertNotSelfApproval($adjustment, $reviewer);

        return DB::transaction(function () use ($adjustment, $reviewer, $comments): AttendanceAdjustment {
            $locked = AttendanceAdjustment::query()
                ->where('id', $adjustment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== AdjustmentStatus::PENDING) {
                throw new DomainException('Attendance adjustment cannot be approved in its current state.');
            }

            $locked->update([
                'status' => AdjustmentStatus::APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $locked->loadMissing('attendanceRecord.schedule');
            if ($locked->attendanceRecord?->schedule !== null) {
                $this->recalculateAction->execute($locked->attendanceRecord->schedule);
            }

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::ATTENDANCE_ADJUSTMENT,
                'request_id' => $locked->id,
                'approver_user_id' => $reviewer->id,
                'action' => ApprovalActionType::APPROVED,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'ATTENDANCE_ADJUSTMENT_APPROVED',
                entityType: AttendanceAdjustment::class,
                entityId: $locked->id,
                beforeValues: $locked->original_values,
                afterValues: $locked->proposed_values,
                actor: $reviewer,
            );

            return $locked->refresh();
        });
    }

    public function reject(
        AttendanceAdjustment $adjustment,
        User $reviewer,
        ?string $comments = null,
    ): AttendanceAdjustment {
        $this->assertNotSelfApproval($adjustment, $reviewer);

        return DB::transaction(function () use ($adjustment, $reviewer, $comments): AttendanceAdjustment {
            $locked = AttendanceAdjustment::query()
                ->where('id', $adjustment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== AdjustmentStatus::PENDING) {
                throw new DomainException('Attendance adjustment cannot be rejected in its current state.');
            }

            $locked->update([
                'status' => AdjustmentStatus::REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::ATTENDANCE_ADJUSTMENT,
                'request_id' => $locked->id,
                'approver_user_id' => $reviewer->id,
                'action' => ApprovalActionType::REJECTED,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'ATTENDANCE_ADJUSTMENT_REJECTED',
                entityType: AttendanceAdjustment::class,
                entityId: $locked->id,
                beforeValues: ['status' => AdjustmentStatus::PENDING->value],
                afterValues: ['status' => AdjustmentStatus::REJECTED->value],
                actor: $reviewer,
            );

            return $locked->refresh();
        });
    }

    private function assertNotSelfApproval(AttendanceAdjustment $adjustment, User $reviewer): void
    {
        $adjustment->loadMissing('attendanceRecord');

        if ($adjustment->requested_by === $reviewer->id) {
            throw new AuthorizationException('You cannot review your own attendance adjustment.');
        }

        if ($reviewer->employee !== null && $adjustment->attendanceRecord?->employee_id === $reviewer->employee->id) {
            throw new AuthorizationException('You cannot review an attendance adjustment for your own attendance record.');
        }
    }
}
