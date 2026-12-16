<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Overtime\Actions\CancelOvertimeRequestAction;
use App\Domain\Overtime\Actions\RecordOvertimePunchAction;
use App\Domain\Overtime\Actions\SubmitOvertimeRequestAction;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Http\Requests\Api\V1\OvertimePunchRequest;
use App\Http\Requests\Api\V1\StoreOvertimeRequestRequest;
use App\Http\Resources\Api\V1\OvertimeRequestResource;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OvertimeController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $requests = OvertimeRequest::query()
            ->where('employee_id', $employee->id)
            ->with('overtimeRecord')
            ->orderByDesc('submitted_at')
            ->paginate((int) $request->integer('per_page', 15));

        return $this->success(
            OvertimeRequestResource::collection($requests->items()),
            'OK',
            200,
            [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        );
    }

    public function store(
        StoreOvertimeRequestRequest $request,
        SubmitOvertimeRequestAction $action,
    ): JsonResponse {
        $employee = $request->user()->employee;
        $scheduleId = $request->input('employee_schedule_id');
        $schedule = $scheduleId !== null ? EmployeeSchedule::findOrFail($scheduleId) : null;

        try {
            $overtimeRequest = $action->execute(
                employee: $employee,
                requestedStartAt: CarbonImmutable::parse($request->input('requested_start_at')),
                requestedEndAt: CarbonImmutable::parse($request->input('requested_end_at')),
                reason: $request->string('reason')->toString(),
                schedule: $schedule,
            );
        } catch (DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new OvertimeRequestResource($overtimeRequest->load('overtimeRecord')),
            'Overtime request submitted.',
            201,
        );
    }

    public function show(OvertimeRequest $overtimeRequest): JsonResponse
    {
        $overtimeRequest->loadMissing(['employee.department', 'overtimeRecord']);
        Gate::authorize('view', $overtimeRequest);

        return $this->success(new OvertimeRequestResource($overtimeRequest));
    }

    public function cancel(
        Request $request,
        OvertimeRequest $overtimeRequest,
        CancelOvertimeRequestAction $action,
    ): JsonResponse {
        Gate::authorize('cancel', $overtimeRequest);

        try {
            $updated = $action->execute($overtimeRequest, $request->user());
        } catch (DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new OvertimeRequestResource($updated->load('overtimeRecord')),
            'Overtime request cancelled.',
        );
    }

    public function start(
        OvertimePunchRequest $request,
        OvertimeRequest $overtimeRequest,
        RecordOvertimePunchAction $action,
    ): JsonResponse {
        return $this->handlePunch($request, $overtimeRequest, $action, 'START');
    }

    public function end(
        OvertimePunchRequest $request,
        OvertimeRequest $overtimeRequest,
        RecordOvertimePunchAction $action,
    ): JsonResponse {
        return $this->handlePunch($request, $overtimeRequest, $action, 'END');
    }

    public function evidence(OvertimeRequest $overtimeRequest, string $type): StreamedResponse
    {
        $overtimeRequest->loadMissing(['employee.department', 'overtimeRecord']);
        Gate::authorize('view', $overtimeRequest);

        $record = $overtimeRequest->overtimeRecord;
        $metadata = match ($type) {
            'start' => $record?->start_evidence_metadata,
            'end' => $record?->end_evidence_metadata,
            default => null,
        };

        $storagePath = is_array($metadata) ? ($metadata['storage_path'] ?? null) : null;

        if (! is_string($storagePath) || ! Storage::disk('private')->exists($storagePath)) {
            abort(404);
        }

        return Storage::disk('private')->response($storagePath);
    }

    private function handlePunch(
        OvertimePunchRequest $request,
        OvertimeRequest $overtimeRequest,
        RecordOvertimePunchAction $action,
        string $punchType,
    ): JsonResponse {
        Gate::authorize('punch', $overtimeRequest);

        $employee = $request->user()->employee;

        try {
            $action->execute(
                employee: $employee,
                overtimeRequest: $overtimeRequest,
                punchType: $punchType,
                selfie: $request->file('selfie'),
                latitude: (float) $request->input('latitude'),
                longitude: (float) $request->input('longitude'),
                gpsAccuracyMeters: (float) $request->input('gps_accuracy_meters'),
                challengeNonce: $request->string('challenge_nonce')->toString(),
                deviceId: $request->string('device_id')->toString(),
                deviceMetadata: $request->input('device_metadata', []),
            );
        } catch (DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new OvertimeRequestResource($overtimeRequest->fresh('overtimeRecord')),
            $punchType === 'START' ? 'Overtime started.' : 'Overtime ended.',
        );
    }
}
