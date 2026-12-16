<?php

namespace App\Console\Commands;

use App\Domain\Attendance\Actions\RecalculateAttendanceRecordAction;
use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Notifications\Notifications\IncompleteAttendanceWarningNotification;
use App\Domain\Organization\Models\Company;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckIncompleteAttendanceCommand extends Command
{
    protected $signature = 'attendance:check-incomplete';

    protected $description = 'Flag incomplete attendance schedules past shift end and send warnings';

    public function handle(RecalculateAttendanceRecordAction $recalculateAction): int
    {
        $timezone = Company::query()->value('timezone') ?? 'Asia/Jakarta';
        $nowLocal = CarbonImmutable::now($timezone);
        $todayLocal = $nowLocal->toDateString();

        $acceptedStatuses = [
            ValidationStatus::ACCEPTED->value,
            ValidationStatus::ACCEPTED_FLAGGED->value,
        ];

        $schedules = EmployeeSchedule::query()
            ->where('schedule_status', ScheduleStatus::PUBLISHED->value)
            ->where('work_date', '<=', $todayLocal)
            ->whereHas('attendanceEvents', function ($query) use ($acceptedStatuses): void {
                $query->where('event_type', AttendanceEventType::CLOCK_IN->value)
                    ->whereIn('validation_status', $acceptedStatuses);
            })
            ->whereDoesntHave('attendanceEvents', function ($query) use ($acceptedStatuses): void {
                $query->where('event_type', AttendanceEventType::CLOCK_OUT->value)
                    ->whereIn('validation_status', $acceptedStatuses);
            })
            ->with(['shift', 'employee.user'])
            ->get();

        $warned = 0;

        foreach ($schedules as $schedule) {
            $workDateStr = $schedule->work_date->toDateString();
            $shiftStartLocal = CarbonImmutable::parse("{$workDateStr} {$schedule->shift->start_time}", $timezone);
            $shiftEndLocal = CarbonImmutable::parse("{$workDateStr} {$schedule->shift->end_time}", $timezone);

            if ($schedule->shift->is_overnight || $shiftEndLocal->lte($shiftStartLocal)) {
                $shiftEndLocal = $shiftEndLocal->addDay();
            }

            if ($shiftEndLocal->gte($nowLocal)) {
                continue;
            }

            $recalculateAction->execute($schedule);

            $user = $schedule->employee?->user;
            if ($user === null) {
                continue;
            }

            $alreadyWarned = DB::table('notifications')
                ->where('notifiable_id', $user->id)
                ->where('type', IncompleteAttendanceWarningNotification::class)
                ->where('data', 'like', "%{$schedule->id}%")
                ->exists();

            if (! $alreadyWarned) {
                $user->notify(new IncompleteAttendanceWarningNotification($schedule));
                $warned++;
            }
        }

        $this->info("Processed incomplete attendance; sent {$warned} warning(s).");

        return self::SUCCESS;
    }
}
