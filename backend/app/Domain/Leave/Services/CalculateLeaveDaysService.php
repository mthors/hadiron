<?php

namespace App\Domain\Leave\Services;

use App\Domain\Employees\Models\Employee;
use App\Domain\Organization\Models\Holiday;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

class CalculateLeaveDaysService
{
    public function execute(
        Employee $employee,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
    ): float {
        $holidayDates = Holiday::query()
            ->whereBetween('holiday_date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->pluck('holiday_date')
            ->map(fn ($date): string => $date->toDateString())
            ->all();

        $scheduledDates = EmployeeSchedule::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->pluck('work_date')
            ->map(fn ($date): string => $date->toDateString())
            ->all();

        $days = 0;

        foreach (CarbonPeriod::create($startDate->toDateString(), $endDate->toDateString()) as $date) {
            $dateString = $date->toDateString();

            if (in_array($dateString, $holidayDates, true)) {
                continue;
            }

            if ($scheduledDates !== []) {
                if (in_array($dateString, $scheduledDates, true) || ! $date->isWeekend()) {
                    $days++;
                }

                continue;
            }

            if (! $date->isWeekend()) {
                $days++;
            }
        }

        return (float) $days;
    }
}
