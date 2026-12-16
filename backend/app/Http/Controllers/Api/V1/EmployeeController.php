<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Organization\Models\Company;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Http\Resources\Api\V1\EmployeeProfileResource;
use App\Http\Resources\Api\V1\EmployeeScheduleResource;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends ApiController
{
    public function profile(Request $request): JsonResponse
    {
        $employee = $request->user()->employee?->load([
            'department',
            'position',
            'primaryWorkLocation',
            'employmentRecords',
        ]);

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        return $this->success(new EmployeeProfileResource($employee));
    }

    public function schedule(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $timezone = Company::query()->value('timezone') ?? 'Asia/Jakarta';
        $todayLocal = CarbonImmutable::now($timezone)->toDateString();

        $schedules = EmployeeSchedule::query()
            ->where('employee_id', $employee->id)
            ->where('schedule_status', ScheduleStatus::PUBLISHED->value)
            ->where('work_date', '>=', $todayLocal)
            ->with(['shift', 'workLocation'])
            ->orderBy('work_date')
            ->limit(31)
            ->get();

        return $this->success(EmployeeScheduleResource::collection($schedules));
    }
}
