<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\Actions\RecordAttendanceAction;
use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Attendance\Services\AttendanceNonceService;
use App\Domain\Organization\Models\Company;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Http\Requests\Api\V1\AttendancePunchRequest;
use App\Http\Resources\Api\V1\AttendanceEventResource;
use App\Http\Resources\Api\V1\AttendanceRecordResource;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends ApiController
{
    public function today(Request $request, AttendanceNonceService $nonceService): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $timezone = Company::query()->value('timezone') ?? 'Asia/Jakarta';
        $todayLocal = CarbonImmutable::now($timezone)->toDateString();

        $acceptedStatuses = [
            ValidationStatus::ACCEPTED->value,
            ValidationStatus::ACCEPTED_FLAGGED->value,
        ];

        $schedule = EmployeeSchedule::query()
            ->where('employee_id', $employee->id)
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
            ->with(['shift', 'workLocation'])
            ->orderByDesc('work_date')
            ->first();

        if ($schedule === null) {
            $schedule = EmployeeSchedule::query()
                ->where('employee_id', $employee->id)
                ->where('work_date', $todayLocal)
                ->where('schedule_status', ScheduleStatus::PUBLISHED->value)
                ->with(['shift', 'workLocation'])
                ->first();
        }

        $targetWorkDate = $schedule?->work_date->toDateString() ?? $todayLocal;

        $record = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->where('work_date', $targetWorkDate)
            ->first();

        return $this->success([
            'work_date' => $targetWorkDate,
            'timezone' => $timezone,
            'challenge_nonce' => $nonceService->generate($employee->id),
            'schedule' => $schedule === null ? null : [
                'id' => $schedule->id,
                'work_date' => $schedule->work_date->toDateString(),
                'shift' => $schedule->shift->only([
                    'id',
                    'name',
                    'start_time',
                    'end_time',
                    'break_duration_minutes',
                    'grace_period_minutes',
                    'is_overnight',
                ]),
                'work_location' => $schedule->workLocation->only([
                    'id',
                    'name',
                    'latitude',
                    'longitude',
                    'geofence_radius_meters',
                    'maximum_gps_accuracy_meters',
                ]),
            ],
            'attendance_record' => $record ? new AttendanceRecordResource($record) : null,
        ]);
    }

    public function config(Request $request): JsonResponse
    {
        $employee = $request->user()->employee?->load('primaryWorkLocation');

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $location = $employee->primaryWorkLocation;

        return $this->success([
            'work_location' => [
                'id' => $location->id,
                'name' => $location->name,
                'address' => $location->address,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'geofence_radius_meters' => $location->geofence_radius_meters,
                'maximum_gps_accuracy_meters' => $location->maximum_gps_accuracy_meters,
                'allow_low_accuracy_flag' => $location->allow_low_accuracy_flag,
                'flagged_accuracy_ceiling_meters' => $location->flagged_accuracy_ceiling_meters,
            ],
        ]);
    }

    public function clockIn(
        AttendancePunchRequest $request,
        RecordAttendanceAction $action,
    ): JsonResponse {
        return $this->handlePunch($request, $action, AttendanceEventType::CLOCK_IN, 201);
    }

    public function clockOut(
        AttendancePunchRequest $request,
        RecordAttendanceAction $action,
    ): JsonResponse {
        return $this->handlePunch($request, $action, AttendanceEventType::CLOCK_OUT, 200);
    }

    public function history(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $records = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->orderByDesc('work_date')
            ->paginate((int) $request->integer('per_page', 15));

        return $this->success(
            AttendanceRecordResource::collection($records->items()),
            'OK',
            200,
            [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
            ],
        );
    }

    private function handlePunch(
        AttendancePunchRequest $request,
        RecordAttendanceAction $action,
        AttendanceEventType $eventType,
        int $successStatus,
    ): JsonResponse {
        $employee = $request->user()->employee;

        try {
            $result = $action->execute(
                employee: $employee,
                eventType: $eventType,
                selfie: $request->file('selfie'),
                latitude: (float) $request->input('latitude'),
                longitude: (float) $request->input('longitude'),
                gpsAccuracyMeters: (float) $request->input('gps_accuracy_meters'),
                idempotencyKey: $request->string('idempotency_key')->toString(),
                challengeNonce: $request->string('challenge_nonce')->toString(),
                deviceId: $request->string('device_id')->toString(),
                scheduleId: $request->string('schedule_id')->toString(),
                clientCapturedAt: $request->input('client_captured_at'),
                deviceMetadata: $request->input('device_metadata', []),
            );
        } catch (DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }

        $event = $result['event']->load('evidence');

        if (! $event->validation_status->isAccepted()) {
            return $this->error(
                'Attendance event rejected.',
                422,
                ['rejection_reason' => [$event->rejection_reason ?? 'REJECTED']],
            );
        }

        return $this->success(
            [
                'event' => new AttendanceEventResource($event),
                'record' => $result['record'] ? new AttendanceRecordResource($result['record']) : null,
                'idempotent_replay' => $result['idempotent_replay'],
            ],
            $result['idempotent_replay'] ? 'Idempotent replay.' : 'Attendance recorded.',
            $result['idempotent_replay'] ? 200 : $successStatus,
        );
    }
}
