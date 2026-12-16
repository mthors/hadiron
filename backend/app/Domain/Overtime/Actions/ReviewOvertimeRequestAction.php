<?php

namespace App\Domain\Overtime\Actions;

use App\Domain\Audit\Enums\ApprovalActionType;
use App\Domain\Audit\Enums\ApprovalRequestType;
use App\Domain\Audit\Models\ApprovalAction;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Notifications\Notifications\OvertimeReviewedNotification;
use App\Domain\Overtime\Enums\OvertimeRecordStatus;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRecord;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class ReviewOvertimeRequestAction
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function approve(OvertimeRequest $overtimeRequest, User $approver, ?string $comments = null): OvertimeRequest
    {
        $this->assertNotSelfApproval($overtimeRequest, $approver);

        $updated = DB::transaction(function () use ($overtimeRequest, $approver, $comments): OvertimeRequest {
            $locked = OvertimeRequest::query()
                ->where('id', $overtimeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== OvertimeRequestStatus::PENDING) {
                throw new DomainException('Overtime request cannot be approved in its current state.');
            }

            $locked->update(['status' => OvertimeRequestStatus::APPROVED]);

            OvertimeRecord::firstOrCreate(
                ['overtime_request_id' => $locked->id],
                ['status' => OvertimeRecordStatus::NOT_STARTED],
            );

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::OVERTIME_REQUEST,
                'request_id' => $locked->id,
                'approver_user_id' => $approver->id,
                'action' => ApprovalActionType::APPROVED,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'OVERTIME_REQUEST_APPROVED',
                entityType: OvertimeRequest::class,
                entityId: $locked->id,
                beforeValues: ['status' => OvertimeRequestStatus::PENDING->value],
                afterValues: ['status' => OvertimeRequestStatus::APPROVED->value],
                actor: $approver,
            );

            return $locked->refresh();
        });

        $updated->loadMissing('employee.user');
        $updated->employee?->user?->notify(new OvertimeReviewedNotification($updated));

        return $updated;
    }

    public function reject(OvertimeRequest $overtimeRequest, User $approver, ?string $comments = null): OvertimeRequest
    {
        $this->assertNotSelfApproval($overtimeRequest, $approver);

        $updated = DB::transaction(function () use ($overtimeRequest, $approver, $comments): OvertimeRequest {
            $locked = OvertimeRequest::query()
                ->where('id', $overtimeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== OvertimeRequestStatus::PENDING) {
                throw new DomainException('Overtime request cannot be rejected in its current state.');
            }

            $locked->update(['status' => OvertimeRequestStatus::REJECTED]);

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::OVERTIME_REQUEST,
                'request_id' => $locked->id,
                'approver_user_id' => $approver->id,
                'action' => ApprovalActionType::REJECTED,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'OVERTIME_REQUEST_REJECTED',
                entityType: OvertimeRequest::class,
                entityId: $locked->id,
                beforeValues: ['status' => OvertimeRequestStatus::PENDING->value],
                afterValues: ['status' => OvertimeRequestStatus::REJECTED->value],
                actor: $approver,
            );

            return $locked->refresh();
        });

        $updated->loadMissing('employee.user');
        $updated->employee?->user?->notify(new OvertimeReviewedNotification($updated));

        return $updated;
    }

    private function assertNotSelfApproval(OvertimeRequest $overtimeRequest, User $approver): void
    {
        if ($approver->employee?->id === $overtimeRequest->employee_id) {
            throw new AuthorizationException('You cannot approve or reject your own overtime request.');
        }
    }
}
