<?php

namespace App\Domain\Overtime\Actions;

use App\Domain\Audit\Enums\ApprovalActionType;
use App\Domain\Audit\Enums\ApprovalRequestType;
use App\Domain\Audit\Models\ApprovalAction;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Overtime\Enums\OvertimeRecordStatus;
use App\Domain\Overtime\Models\OvertimeRecord;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class VerifyOvertimeRecordAction
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function execute(
        OvertimeRecord $record,
        User $verifier,
        int $verifiedMinutes,
        ?string $comments = null,
    ): OvertimeRecord {
        $record->loadMissing('overtimeRequest');

        if ($verifier->employee?->id === $record->overtimeRequest->employee_id) {
            throw new AuthorizationException('You cannot verify your own overtime record.');
        }

        if ($verifiedMinutes < 0) {
            throw new DomainException('Verified minutes must be non-negative.');
        }

        return DB::transaction(function () use ($record, $verifier, $verifiedMinutes, $comments): OvertimeRecord {
            $locked = OvertimeRecord::query()
                ->where('id', $record->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== OvertimeRecordStatus::COMPLETED) {
                throw new DomainException('Only completed overtime records can be verified.');
            }

            $locked->update([
                'verified_minutes' => $verifiedMinutes,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'status' => OvertimeRecordStatus::VERIFIED,
            ]);

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::OVERTIME_REQUEST,
                'request_id' => $locked->overtime_request_id,
                'approver_user_id' => $verifier->id,
                'action' => ApprovalActionType::VERIFIED,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'OVERTIME_VERIFIED',
                entityType: OvertimeRecord::class,
                entityId: $locked->id,
                beforeValues: ['status' => OvertimeRecordStatus::COMPLETED->value],
                afterValues: [
                    'status' => OvertimeRecordStatus::VERIFIED->value,
                    'verified_minutes' => $verifiedMinutes,
                ],
                actor: $verifier,
            );

            return $locked->refresh();
        });
    }
}
