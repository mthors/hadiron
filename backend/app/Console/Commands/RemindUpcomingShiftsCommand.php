<?php

namespace App\Console\Commands;

use App\Domain\Notifications\Notifications\UpcomingShiftReminderNotification;
use App\Domain\Organization\Models\Company;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RemindUpcomingShiftsCommand extends Command
{
    protected $signature = 'attendance:remind-upcoming-shifts';

    protected $description = 'Send reminder notifications for shifts starting within 60 minutes';

    public function handle(): int
    {
        $timezone = Company::query()->value('timezone') ?? 'Asia/Jakarta';
        $nowLocal = CarbonImmutable::now($timezone);
        $windowEnd = $nowLocal->addMinutes(60);

        $schedules = EmployeeSchedule::query()
            ->where('schedule_status', ScheduleStatus::PUBLISHED->value)
            ->where('work_date', $nowLocal->toDateString())
            ->with(['shift', 'employee.user'])
            ->get();

        $reminded = 0;

        foreach ($schedules as $schedule) {
            $shiftStartLocal = CarbonImmutable::parse(
                "{$schedule->work_date->toDateString()} {$schedule->shift->start_time}",
                $timezone,
            );

            if ($shiftStartLocal->lt($nowLocal) || $shiftStartLocal->gt($windowEnd)) {
                continue;
            }

            $user = $schedule->employee?->user;
            if ($user === null) {
                continue;
            }

            $alreadyReminded = DB::table('notifications')
                ->where('notifiable_id', $user->id)
                ->where('type', UpcomingShiftReminderNotification::class)
                ->where('data', 'like', "%{$schedule->id}%")
                ->exists();

            if (! $alreadyReminded) {
                $user->notify(new UpcomingShiftReminderNotification($schedule));
                $reminded++;
            }
        }

        $this->info("Sent {$reminded} upcoming shift reminder(s).");

        return self::SUCCESS;
    }
}
