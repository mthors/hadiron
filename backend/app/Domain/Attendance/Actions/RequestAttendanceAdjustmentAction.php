<?php

namespace App\Domain\Attendance\Actions;

use App\Domain\Attendance\Enums\AdjustmentStatus;
use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class RequestAttendanceAdjustmentAction
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $proposedValues
     */
    public function execute(
        AttendanceRecord $record,
        User $requester,
        array $proposedValues,
        string $reason,
    ): AttendanceAdjustment {
        if (trim($reason) === '') {
            throw new DomainException('A reason is required for an attendance adjustment.');
        }

        return DB::transaction(function () use ($record, $requester, $proposedValues, $reason): AttendanceAdjustment {
            $originalValues = [
                'actual_clock_in_at' => $record->actual_clock_in_at?->toIso8601String(),
                'actual_clock_out_at' => $record->actual_clock_out_at?->toIso8601String(),
                'attendance_status' => $record->attendance_status?->value,
            ];

            $adjustment = AttendanceAdjustment::create([
                'attendance_record_id' => $record->id,
                'requested_by' => $requester->id,
                'original_values' => $originalValues,
                'proposed_values' => $proposedValues,
                'reason' => $reason,
                'status' => AdjustmentStatus::PENDING,
            ]);

            $this->auditLogger->log(
                action: 'ATTENDANCE_ADJUSTMENT_REQUESTED',
                entityType: AttendanceAdjustment::class,
                entityId: $adjustment->id,
                beforeValues: $originalValues,
                afterValues: $proposedValues,
                actor: $requester,
            );

            return $adjustment;
        });
    }
}
