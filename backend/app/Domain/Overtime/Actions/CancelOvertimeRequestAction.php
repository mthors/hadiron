<?php

namespace App\Domain\Overtime\Actions;

use App\Domain\Audit\Enums\ApprovalActionType;
use App\Domain\Audit\Enums\ApprovalRequestType;
use App\Domain\Audit\Models\ApprovalAction;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CancelOvertimeRequestAction
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function execute(OvertimeRequest $overtimeRequest, User $actor): OvertimeRequest
    {
        return DB::transaction(function () use ($overtimeRequest, $actor): OvertimeRequest {
            $locked = OvertimeRequest::query()
                ->where('id', $overtimeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== OvertimeRequestStatus::PENDING) {
                throw new DomainException('Only pending overtime requests can be cancelled.');
            }

            $locked->update(['status' => OvertimeRequestStatus::CANCELLED]);

            ApprovalAction::create([
                'request_type' => ApprovalRequestType::OVERTIME_REQUEST,
                'request_id' => $locked->id,
                'approver_user_id' => $actor->id,
                'action' => ApprovalActionType::CANCELLED,
                'acted_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'OVERTIME_REQUEST_CANCELLED',
                entityType: OvertimeRequest::class,
                entityId: $locked->id,
                beforeValues: ['status' => OvertimeRequestStatus::PENDING->value],
                afterValues: ['status' => OvertimeRequestStatus::CANCELLED->value],
                actor: $actor,
            );

            return $locked->refresh();
        });
    }
}
