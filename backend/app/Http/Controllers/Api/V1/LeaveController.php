<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Leave\Actions\CancelLeaveRequestAction;
use App\Domain\Leave\Actions\SubmitLeaveRequestAction;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Http\Requests\Api\V1\StoreLeaveRequestRequest;
use App\Http\Resources\Api\V1\LeaveRequestResource;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveController extends ApiController
{
    public function types(): JsonResponse
    {
        $types = LeaveType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'annual_entitlement', 'requires_documentation', 'is_paid']);

        return $this->success($types);
    }

    public function balances(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $year = (int) $request->integer('year', now()->year);

        $balances = LeaveBalance::query()
            ->where('employee_id', $employee->id)
            ->where('effective_year', $year)
            ->with('leaveType:id,name,code,is_paid')
            ->get()
            ->map(fn (LeaveBalance $balance): array => [
                'id' => $balance->id,
                'leave_type' => $balance->leaveType?->only(['id', 'name', 'code', 'is_paid']),
                'entitlement_days' => (float) $balance->entitlement_days,
                'used_days' => (float) $balance->used_days,
                'available_days' => (float) $balance->available_days,
                'effective_year' => $balance->effective_year,
            ]);

        return $this->success($balances);
    }

    public function index(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return $this->error('Employee profile not found.', 404);
        }

        $requests = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->with('leaveType')
            ->orderByDesc('submitted_at')
            ->paginate((int) $request->integer('per_page', 15));

        return $this->success(
            LeaveRequestResource::collection($requests->items()),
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
        StoreLeaveRequestRequest $request,
        SubmitLeaveRequestAction $action,
    ): JsonResponse {
        $employee = $request->user()->employee;
        $leaveType = LeaveType::findOrFail($request->string('leave_type_id')->toString());

        try {
            $leaveRequest = $action->execute(
                employee: $employee,
                leaveType: $leaveType,
                startDate: CarbonImmutable::parse($request->input('start_date')),
                endDate: CarbonImmutable::parse($request->input('end_date')),
                reason: $request->string('reason')->toString(),
                attachment: $request->file('attachment'),
            );
        } catch (DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new LeaveRequestResource($leaveRequest->load('leaveType')),
            'Leave request submitted.',
            201,
        );
    }

    public function show(LeaveRequest $leaveRequest): JsonResponse
    {
        $leaveRequest->loadMissing(['employee.department', 'leaveType']);
        Gate::authorize('view', $leaveRequest);

        return $this->success(new LeaveRequestResource($leaveRequest));
    }

    public function cancel(
        Request $request,
        LeaveRequest $leaveRequest,
        CancelLeaveRequestAction $action,
    ): JsonResponse {
        Gate::authorize('cancel', $leaveRequest);

        try {
            $updated = $action->execute($leaveRequest, $request->user());
        } catch (DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            new LeaveRequestResource($updated->load('leaveType')),
            'Leave request cancelled.',
        );
    }

    public function attachment(LeaveRequest $leaveRequest): StreamedResponse
    {
        $leaveRequest->loadMissing('employee.department');
        Gate::authorize('viewAttachment', $leaveRequest);

        if ($leaveRequest->attachment_path === null || ! Storage::disk('private')->exists($leaveRequest->attachment_path)) {
            abort(404);
        }

        return Storage::disk('private')->response($leaveRequest->attachment_path);
    }
}
