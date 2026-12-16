<?php

namespace App\Domain\Leave\Actions;

use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Employees\Models\Employee;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Leave\Services\CalculateLeaveDaysService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SubmitLeaveRequestAction
{
    public function __construct(
        private readonly CalculateLeaveDaysService $calculateDaysService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function execute(
        Employee $employee,
        LeaveType $leaveType,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        string $reason,
        ?UploadedFile $attachment = null,
    ): LeaveRequest {
        if ($endDate->lt($startDate)) {
            throw new DomainException('End date must be on or after start date.');
        }

        if ($leaveType->requires_documentation && $attachment === null) {
            throw new DomainException('Supporting documentation is required for this leave type.');
        }

        $requestedDays = $this->calculateDaysService->execute($employee, $startDate, $endDate);

        if ($requestedDays <= 0) {
            throw new DomainException('Selected date range contains no working days.');
        }

        $attachmentPath = null;

        if ($attachment !== null) {
            $extension = $attachment->guessExtension() ?: 'pdf';
            $attachmentPath = "leave-attachments/{$employee->id}/".Str::uuid()->toString().".{$extension}";
            $stored = Storage::disk('private')->putFileAs(
                dirname($attachmentPath),
                $attachment,
                basename($attachmentPath),
            );

            if ($stored === false) {
                throw new DomainException('Failed to store leave attachment.');
            }
        }

        try {
            return DB::transaction(function () use (
                $employee,
                $leaveType,
                $startDate,
                $endDate,
                $requestedDays,
                $reason,
                $attachmentPath,
            ): LeaveRequest {
                $hasOverlap = LeaveRequest::query()
                    ->where('employee_id', $employee->id)
                    ->whereIn('status', [
                        LeaveRequestStatus::PENDING->value,
                        LeaveRequestStatus::SUPERVISOR_APPROVED->value,
                        LeaveRequestStatus::APPROVED->value,
                    ])
                    ->whereDate('start_date', '<=', $endDate->toDateString())
                    ->whereDate('end_date', '>=', $startDate->toDateString())
                    ->exists();

                if ($hasOverlap) {
                    throw new DomainException('Leave request overlaps with an existing leave request.');
                }

                if ($leaveType->annual_entitlement !== null) {
                    $balance = LeaveBalance::query()
                        ->where('employee_id', $employee->id)
                        ->where('leave_type_id', $leaveType->id)
                        ->where('effective_year', $startDate->year)
                        ->first();

                    if ($balance === null || (float) $balance->available_days < $requestedDays) {
                        throw new DomainException('Insufficient leave balance.');
                    }
                }

                $leaveRequest = LeaveRequest::create([
                    'employee_id' => $employee->id,
                    'leave_type_id' => $leaveType->id,
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'requested_days' => $requestedDays,
                    'reason' => $reason,
                    'attachment_path' => $attachmentPath,
                    'status' => LeaveRequestStatus::PENDING,
                    'submitted_at' => now(),
                ]);

                $this->auditLogger->log(
                    action: 'LEAVE_REQUEST_SUBMITTED',
                    entityType: LeaveRequest::class,
                    entityId: $leaveRequest->id,
                    beforeValues: null,
                    afterValues: [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $leaveType->id,
                        'start_date' => $startDate->toDateString(),
                        'end_date' => $endDate->toDateString(),
                        'requested_days' => $requestedDays,
                        'status' => LeaveRequestStatus::PENDING->value,
                    ],
                );

                return $leaveRequest;
            });
        } catch (Throwable $e) {
            if ($attachmentPath !== null) {
                Storage::disk('private')->delete($attachmentPath);
            }

            throw $e;
        }
    }
}
