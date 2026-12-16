<?php

namespace App\Domain\Attendance\Actions;

use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Organization\Models\Company;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Carbon\CarbonImmutable;

class RecalculateAttendanceRecordAction
{
    public function execute(EmployeeSchedule $schedule): AttendanceRecord
    {
        $schedule->loadMissing('shift');
        $shift = $schedule->shift;
        $timezone = Company::query()->value('timezone') ?? 'Asia/Jakarta';
        $workDateStr = $schedule->work_date->toDateString();

        $acceptedStatuses = [
            ValidationStatus::ACCEPTED->value,
            ValidationStatus::ACCEPTED_FLAGGED->value,
        ];

        $clockInEvent = AttendanceEvent::query()
            ->where('employee_schedule_id', $schedule->id)
            ->where('event_type', AttendanceEventType::CLOCK_IN->value)
            ->whereIn('validation_status', $acceptedStatuses)
            ->orderBy('server_recorded_at')
            ->first();

        $clockOutEvent = AttendanceEvent::query()
            ->where('employee_schedule_id', $schedule->id)
            ->where('event_type', AttendanceEventType::CLOCK_OUT->value)
            ->whereIn('validation_status', $acceptedStatuses)
            ->orderByDesc('server_recorded_at')
            ->first();

        $shiftStartLocal = CarbonImmutable::parse("{$workDateStr} {$shift->start_time}", $timezone);
        $shiftEndLocal = CarbonImmutable::parse("{$workDateStr} {$shift->end_time}", $timezone);

        if ($shift->is_overnight || $shiftEndLocal->lte($shiftStartLocal)) {
            $shiftEndLocal = $shiftEndLocal->addDay();
        }

        $lateMinutes = 0;
        $earlyDepartureMinutes = 0;
        $workedMinutes = 0;

        if ($clockInEvent === null) {
            $status = AttendanceStatus::ABSENT;
        } else {
            $clockInLocal = CarbonImmutable::instance($clockInEvent->server_recorded_at)->setTimezone($timezone);
            $graceCutoff = $shiftStartLocal->addMinutes($shift->grace_period_minutes);

            if ($clockInLocal->gt($graceCutoff)) {
                $lateMinutes = (int) $shiftStartLocal->diffInMinutes($clockInLocal);
            }

            if ($clockOutEvent === null) {
                $status = AttendanceStatus::INCOMPLETE;
            } else {
                $clockOutLocal = CarbonImmutable::instance($clockOutEvent->server_recorded_at)->setTimezone($timezone);

                if ($clockOutLocal->lt($shiftEndLocal)) {
                    $earlyDepartureMinutes = (int) $clockOutLocal->diffInMinutes($shiftEndLocal);
                }

                $grossMinutes = max(0, (int) $clockInLocal->diffInMinutes($clockOutLocal, false));
                $workedMinutes = $grossMinutes > $shift->break_duration_minutes
                    ? $grossMinutes - $shift->break_duration_minutes
                    : $grossMinutes;

                if ($lateMinutes > 0) {
                    $status = AttendanceStatus::LATE;
                } elseif ($earlyDepartureMinutes > 0) {
                    $status = AttendanceStatus::EARLY_DEPARTURE;
                } else {
                    $status = AttendanceStatus::PRESENT;
                }
            }
        }

        $existing = AttendanceRecord::query()
            ->where('employee_id', $schedule->employee_id)
            ->where('work_date', $workDateStr)
            ->first();

        $attributes = [
            'employee_schedule_id' => $schedule->id,
            'clock_in_event_id' => $clockInEvent?->id,
            'clock_out_event_id' => $clockOutEvent?->id,
            'actual_clock_in_at' => $clockInEvent?->server_recorded_at,
            'actual_clock_out_at' => $clockOutEvent?->server_recorded_at,
            'late_minutes' => $lateMinutes,
            'early_departure_minutes' => $earlyDepartureMinutes,
            'worked_minutes' => $workedMinutes,
            'attendance_status' => $status,
            'calculation_version' => ($existing?->calculation_version ?? 0) + 1,
            'last_calculated_at' => now(),
        ];

        if ($existing !== null) {
            $existing->update($attributes);

            return $existing->refresh();
        }

        return AttendanceRecord::create([
            'employee_id' => $schedule->employee_id,
            'work_date' => $workDateStr,
            ...$attributes,
        ]);
    }
}
