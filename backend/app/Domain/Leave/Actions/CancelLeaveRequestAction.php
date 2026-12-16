<?php

namespace App\Domain\Leave\Actions;

use App\Domain\Audit\Enums\ApprovalActionType;
use App\Domain\Audit\Enums\ApprovalRequestType;
use App\Domain\Audit\Models\ApprovalAction;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveRequest;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CancelLeaveRequestAction
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function execute(LeaveRequest $leaveRequest, User $actor): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $actor): LeaveRequest {
            $locked = LeaveRequest::query()
                ->where('id', $leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [LeaveRequestStatus::PENDING, LeaveRequestStatus::SUPERVISOR_APPROVED], true)) {
                throw new DomainException('Only pending or supervisor-approved leave requests can be cancelled.');
            }

            $previousStatus = $locked->status->value;
            $locked->update(['status' => LeaveRequestStatus::CANCELLED]);

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::LEAVE_REQUEST,
                'request_id' => $locked->id,
                'approver_user_id' => $actor->id,
                'action' => ApprovalActionType::CANCELLED,
                'acted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'LEAVE_REQUEST_CANCELLED',
                entityType: LeaveRequest::class,
                entityId: $locked->id,
                beforeValues: ['status' => $previousStatus],
                afterValues: ['status' => LeaveRequestStatus::CANCELLED->value],
                actor: $actor,
            );

            return $locked->refresh();
        });
    }
}
