<?php

namespace App\Domain\Attendance\Actions;

use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LogManualAttendanceAction
{
    public function __construct(
        private readonly RecalculateAttendanceRecordAction $recalculateAction,
    ) {}

    /**
     * @return array{event: AttendanceEvent, record: AttendanceRecord}
     */
    public function execute(
        EmployeeSchedule $schedule,
        AttendanceEventType $eventType,
        User $actor,
        string $notes,
        ?CarbonImmutable $recordedAt = null,
    ): array {
        if (trim($notes) === '') {
            throw new DomainException('A reason is required for manual attendance entries.');
        }

        return DB::transaction(function () use ($schedule, $eventType, $actor, $notes, $recordedAt): array {
            $event = AttendanceEvent::create([
                'employee_id' => $schedule->employee_id,
                'employee_schedule_id' => $schedule->id,
                'work_location_id' => $schedule->work_location_id,
                'event_type' => $eventType,
                'source' => AttendanceSource::HR_MANUAL,
                'server_recorded_at' => ($recordedAt ?? CarbonImmutable::now())->utc(),
                'idempotency_key' => 'manual-'.Str::uuid()->toString(),
                'validation_status' => ValidationStatus::ACCEPTED,
                'recorded_by_user_id' => $actor->id,
                'notes' => $notes,
            ]);

            $record = $this->recalculateAction->execute($schedule);

            return [
                'event' => $event,
                'record' => $record,
            ];
        });
    }
}
