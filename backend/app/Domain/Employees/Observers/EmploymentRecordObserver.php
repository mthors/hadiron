<?php

namespace App\Domain\Employees\Observers;

use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Employees\Models\EmploymentRecord;

class EmploymentRecordObserver
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function created(EmploymentRecord $record): void
    {
        $this->auditLogger->log(
            action: 'EMPLOYMENT_RECORD_CREATED',
            entityType: EmploymentRecord::class,
            entityId: $record->id,
            beforeValues: null,
            afterValues: [
                'employee_id' => $record->employee_id,
                'employment_type' => $record->employment_type,
                'status' => $record->status,
                'basic_salary' => $record->basic_salary,
            ],
        );
    }

    public function updated(EmploymentRecord $record): void
    {
        if (! $record->wasChanged('basic_salary') && ! $record->wasChanged('status')) {
            return;
        }

        $before = [];
        $after = [];

        foreach (['basic_salary', 'status'] as $field) {
            if ($record->wasChanged($field)) {
                $before[$field] = $record->getOriginal($field);
                $after[$field] = $record->getAttribute($field);
            }
        }

        $this->auditLogger->log(
            action: 'EMPLOYMENT_RECORD_UPDATED',
            entityType: EmploymentRecord::class,
            entityId: $record->id,
            beforeValues: $before,
            afterValues: $after,
        );
    }
}
