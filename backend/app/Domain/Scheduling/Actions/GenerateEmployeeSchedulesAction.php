<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Organization\Models\Holiday;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Domain\Scheduling\Models\Shift;
use App\Models\User;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerateEmployeeSchedulesAction
{
    /**
     * @param  array<int, string>  $employeeIds
     * @return Collection<int, EmployeeSchedule>
     */
    public function execute(
        array $employeeIds,
        Shift $shift,
        WorkLocation $workLocation,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        User $createdBy,
        ScheduleStatus $status = ScheduleStatus::PUBLISHED,
    ): Collection {
        return DB::transaction(function () use (
            $employeeIds,
            $shift,
            $workLocation,
            $startDate,
            $endDate,
            $createdBy,
            $status,
        ): Collection {
            $holidayDates = Holiday::query()
                ->whereBetween('holiday_date', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->pluck('holiday_date')
                ->map(fn ($date): string => $date->toDateString())
                ->all();

            $applicableWeekdays = array_map('intval', $shift->applicable_weekdays ?? []);
            $period = CarbonPeriod::create($startDate->toDateString(), $endDate->toDateString());
            $schedules = collect();

            foreach ($period as $date) {
                $dateString = $date->toDateString();

                if (! in_array($date->dayOfWeekIso, $applicableWeekdays, true)) {
                    continue;
                }

                if (in_array($dateString, $holidayDates, true)) {
                    continue;
                }

                foreach ($employeeIds as $employeeId) {
                    $existing = EmployeeSchedule::query()
                        ->where('employee_id', $employeeId)
                        ->where('work_date', $dateString)
                        ->first();

                    if ($existing !== null) {
                        $hasAcceptedEvents = $existing->attendanceEvents()
                            ->whereIn('validation_status', [
                                ValidationStatus::ACCEPTED->value,
                                ValidationStatus::ACCEPTED_FLAGGED->value,
                            ])
                            ->exists();

                        if ($existing->schedule_status === ScheduleStatus::PUBLISHED && $hasAcceptedEvents) {
                            throw new DomainException("Cannot modify published schedule for {$dateString} after accepted attendance events exist.");
                        }

                        $existing->update([
                            'shift_id' => $shift->id,
                            'work_location_id' => $workLocation->id,
                            'schedule_status' => $status,
                            'version' => $existing->version + 1,
                            'published_at' => $status === ScheduleStatus::PUBLISHED ? now() : null,
                        ]);

                        $schedules->push($existing->refresh());
                    } else {
                        $schedules->push(EmployeeSchedule::create([
                            'employee_id' => $employeeId,
                            'shift_id' => $shift->id,
                            'work_location_id' => $workLocation->id,
                            'work_date' => $dateString,
                            'schedule_status' => $status,
                            'version' => 1,
                            'published_at' => $status === ScheduleStatus::PUBLISHED ? now() : null,
                            'created_by' => $createdBy->id,
                        ]));
                    }
                }
            }

            return $schedules;
        });
    }
}
