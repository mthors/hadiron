<?php

use App\Domain\Attendance\Actions\RequestAttendanceAdjustmentAction;
use App\Domain\Attendance\Actions\ReviewAttendanceAdjustmentAction;
use App\Domain\Attendance\Enums\AdjustmentStatus;
use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Employees\Actions\CreateEmployeeAction;
use App\Domain\Employees\Actions\RegisterDeviceAction;
use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Leave\Actions\ReviewLeaveRequestAction;
use App\Domain\Leave\Actions\SubmitLeaveRequestAction;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Organization\Models\Company;
use App\Domain\Organization\Models\Department;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Overtime\Actions\ReviewOvertimeRequestAction;
use App\Domain\Overtime\Actions\VerifyOvertimeRecordAction;
use App\Domain\Overtime\Enums\OvertimeRecordStatus;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRecord;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Domain\Scheduling\Models\Shift;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('private');
});

function createM5Fixtures(): array
{
    Company::first()->update(['timezone' => 'Asia/Jakarta']);

    $engDept = Department::create(['name' => 'Engineering', 'code' => 'ENG-M5', 'is_active' => true]);
    $salesDept = Department::create(['name' => 'Sales', 'code' => 'SLS-M5', 'is_active' => true]);
    $pos = Position::create(['name' => 'Engineer', 'code' => 'ENG-POS', 'is_active' => true]);
    $loc = WorkLocation::create([
        'name' => 'Jakarta HQ',
        'address' => 'Jl. Sudirman',
        'latitude' => -6.2087634,
        'longitude' => 106.8455990,
        'geofence_radius_meters' => 100,
        'maximum_gps_accuracy_meters' => 30,
        'flagged_accuracy_ceiling_meters' => 80,
    ]);

    $employee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-M5-1',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'email' => 'budi.m5@example.com',
        'phone' => '081234500001',
        'department_id' => $engDept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);

    $device = app(RegisterDeviceAction::class)->execute($employee, 'dev-m5-1', 'android', 'Pixel');

    $supervisor = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-M5-SUP',
        'first_name' => 'Rudi',
        'last_name' => 'Lead',
        'email' => 'rudi.m5@example.com',
        'phone' => '081234500002',
        'department_id' => $engDept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);
    $supervisor->user->syncRoles(['Supervisor']);
    $engDept->update(['supervisor_employee_id' => $supervisor->id]);

    $unscopedSupervisor = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-M5-SUP2',
        'first_name' => 'Tono',
        'last_name' => 'SalesLead',
        'email' => 'tono.m5@example.com',
        'phone' => '081234500003',
        'department_id' => $salesDept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);
    $unscopedSupervisor->user->syncRoles(['Supervisor']);
    $salesDept->update(['supervisor_employee_id' => $unscopedSupervisor->id]);

    $hrAdmin = User::factory()->create();
    $hrAdmin->assignRole('HR Administrator');

    $sysAdmin = User::factory()->create();
    $sysAdmin->assignRole('System Administrator');

    return [$employee, $device, $supervisor, $unscopedSupervisor, $hrAdmin, $sysAdmin, $loc];
}

function makeM5Selfie(int $seed = 1): UploadedFile
{
    $image = imagecreatetruecolor(10, 10);
    $color = imagecolorallocate($image, ($seed * 29) % 255, ($seed * 53) % 255, ($seed * 97) % 255);
    imagefill($image, 0, 0, $color);
    ob_start();
    imagejpeg($image);
    $content = ob_get_clean();
    imagedestroy($image);

    return UploadedFile::fake()->createWithContent("selfie-{$seed}.jpg", $content);
}

it('deducts leave balance transactionally, rejects insufficient balance, and marks attendance ON_LEAVE', function () {
    [$employee, , $supervisor, , $hrAdmin] = createM5Fixtures();
    $annualType = LeaveType::where('code', 'ANNUAL')->firstOrFail();

    $balance = LeaveBalance::create([
        'employee_id' => $employee->id,
        'leave_type_id' => $annualType->id,
        'entitlement_days' => 5,
        'used_days' => 0,
        'available_days' => 5,
        'effective_year' => 2026,
    ]);

    // 2026-12-21 to 2026-12-22 (Mon-Tue = 2 days)
    $leaveRequest = app(SubmitLeaveRequestAction::class)->execute(
        employee: $employee,
        leaveType: $annualType,
        startDate: CarbonImmutable::parse('2026-12-21'),
        endDate: CarbonImmutable::parse('2026-12-22'),
        reason: 'Family trip',
    );

    // Supervisor first-stage approval
    app(ReviewLeaveRequestAction::class)->approve($leaveRequest, $supervisor->user, 'Approved by lead');
    expect($leaveRequest->refresh()->status)->toBe(LeaveRequestStatus::SUPERVISOR_APPROVED);
    expect((float) $balance->refresh()->available_days)->toBe(5.0);

    // HR final approval deducts balance and marks attendance ON_LEAVE
    app(ReviewLeaveRequestAction::class)->approve($leaveRequest, $hrAdmin, 'Final approval');
    expect($leaveRequest->refresh()->status)->toBe(LeaveRequestStatus::APPROVED);
    expect((float) $balance->refresh()->used_days)->toBe(2.0);
    expect((float) $balance->available_days)->toBe(3.0);

    expect(
        AttendanceRecord::where('employee_id', $employee->id)
            ->where('work_date', '2026-12-21')
            ->first()?->attendance_status
    )->toBe(AttendanceStatus::ON_LEAVE);

    // Insufficient balance (requesting 5 days when only 3 available)
    expect(fn () => app(SubmitLeaveRequestAction::class)->execute(
        employee: $employee,
        leaveType: $annualType,
        startDate: CarbonImmutable::parse('2026-12-28'),
        endDate: CarbonImmutable::parse('2027-01-01'),
        reason: 'Too many days',
    ))->toThrow(DomainException::class);
});

it('rejects overlapping leave requests and allows cancelling pending requests via API', function () {
    [$employee] = createM5Fixtures();
    $annualType = LeaveType::where('code', 'ANNUAL')->firstOrFail();

    LeaveBalance::create([
        'employee_id' => $employee->id,
        'leave_type_id' => $annualType->id,
        'entitlement_days' => 12,
        'used_days' => 0,
        'available_days' => 12,
        'effective_year' => 2026,
    ]);

    $token = $employee->user->createToken('mobile')->plainTextToken;

    $res = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/leave/requests', [
            'leave_type_id' => $annualType->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-23',
            'reason' => 'Vacation',
        ])
        ->assertCreated();

    $requestId = $res->json('data.id');

    // Overlapping request rejected
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/leave/requests', [
            'leave_type_id' => $annualType->id,
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-24',
            'reason' => 'Overlap',
        ])
        ->assertStatus(422);

    // Cancel pending request
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("/api/v1/leave/requests/{$requestId}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', LeaveRequestStatus::CANCELLED->value);
});

it('executes full overtime lifecycle and keeps planned, actual, and verified minutes separate', function () {
    [$employee, $device, , , $hrAdmin] = createM5Fixtures();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $submitRes = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/overtime/requests', [
            'requested_start_at' => '2026-12-16 18:00:00',
            'requested_end_at' => '2026-12-16 20:00:00',
            'reason' => 'Release deployment',
        ])
        ->assertCreated();

    $overtimeId = $submitRes->json('data.id');
    $overtimeRequest = OvertimeRequest::findOrFail($overtimeId);

    // Start punch fails before approval
    $nonce0 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post("/api/v1/overtime/requests/{$overtimeId}/start", [
            'selfie' => makeM5Selfie(1),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'challenge_nonce' => $nonce0,
            'device_id' => $device->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    // Approve overtime
    app(ReviewOvertimeRequestAction::class)->approve($overtimeRequest, $hrAdmin);
    expect($overtimeRequest->refresh()->status)->toBe(OvertimeRequestStatus::APPROVED);

    // Start punch with invalid nonce fails
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post("/api/v1/overtime/requests/{$overtimeId}/start", [
            'selfie' => makeM5Selfie(2),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'challenge_nonce' => 'bad-nonce',
            'device_id' => $device->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    // Start punch with mock location fails
    $nonceMock = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post("/api/v1/overtime/requests/{$overtimeId}/start", [
            'selfie' => makeM5Selfie(3),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'challenge_nonce' => $nonceMock,
            'device_id' => $device->id,
            'device_metadata' => ['is_mock_location' => true],
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    // Valid start punch
    $nonceStart = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post("/api/v1/overtime/requests/{$overtimeId}/start", [
            'selfie' => makeM5Selfie(4),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'challenge_nonce' => $nonceStart,
            'device_id' => $device->id,
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.overtime_record.status', OvertimeRecordStatus::IN_PROGRESS->value);

    // Valid end punch
    $nonceEnd = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post("/api/v1/overtime/requests/{$overtimeId}/end", [
            'selfie' => makeM5Selfie(5),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'challenge_nonce' => $nonceEnd,
            'device_id' => $device->id,
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.overtime_record.status', OvertimeRecordStatus::COMPLETED->value);

    $record = OvertimeRecord::where('overtime_request_id', $overtimeId)->firstOrFail();

    app(VerifyOvertimeRecordAction::class)->execute($record, $hrAdmin, 90, 'Verified 90m');

    $record->refresh();
    $overtimeRequest->refresh();

    expect($overtimeRequest->requested_minutes)->toBe(120);
    expect($record->actual_minutes)->toBe(0);
    expect($record->verified_minutes)->toBe(90);
    expect($record->status)->toBe(OvertimeRecordStatus::VERIFIED);
});

it('updates attendance_records on adjustment approval while leaving raw attendance_events untouched', function () {
    [$employee, $device, $supervisor, , $hrAdmin, , $loc] = createM5Fixtures();

    $shift = Shift::create([
        'name' => 'Day',
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
        'break_duration_minutes' => 60,
        'grace_period_minutes' => 15,
        'required_work_minutes' => 420,
        'applicable_weekdays' => [1, 2, 3, 4, 5],
        'is_overnight' => false,
        'is_active' => true,
    ]);

    $schedule = EmployeeSchedule::create([
        'employee_id' => $employee->id,
        'shift_id' => $shift->id,
        'work_location_id' => $loc->id,
        'work_date' => '2026-12-14',
        'schedule_status' => ScheduleStatus::PUBLISHED,
        'published_at' => now(),
        'created_by' => $hrAdmin->id,
    ]);

    $originalIn = CarbonImmutable::parse('2026-12-14 09:30:00', 'Asia/Jakarta')->utc();
    $event = AttendanceEvent::create([
        'employee_id' => $employee->id,
        'employee_schedule_id' => $schedule->id,
        'work_location_id' => $loc->id,
        'device_id' => $device->id,
        'event_type' => AttendanceEventType::CLOCK_IN,
        'source' => AttendanceSource::MOBILE,
        'server_recorded_at' => $originalIn,
        'idempotency_key' => 'adj-in-1',
        'validation_status' => ValidationStatus::ACCEPTED,
    ]);

    $record = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'employee_schedule_id' => $schedule->id,
        'work_date' => '2026-12-14',
        'clock_in_event_id' => $event->id,
        'actual_clock_in_at' => $originalIn,
        'late_minutes' => 30,
        'attendance_status' => AttendanceStatus::LATE,
        'calculation_version' => 1,
        'last_calculated_at' => now(),
    ]);

    $correctedIn = CarbonImmutable::parse('2026-12-14 09:00:00', 'Asia/Jakarta')->utc()->toIso8601String();
    $correctedOut = CarbonImmutable::parse('2026-12-14 17:00:00', 'Asia/Jakarta')->utc()->toIso8601String();

    $adjustment = app(RequestAttendanceAdjustmentAction::class)->execute(
        $record,
        $supervisor->user,
        [
            'actual_clock_in_at' => $correctedIn,
            'actual_clock_out_at' => $correctedOut,
        ],
        'Forgot phone at gate',
    );

    app(ReviewAttendanceAdjustmentAction::class)->approve($adjustment, $hrAdmin, 'Approved');

    $record->refresh();
    $event->refresh();

    expect($record->attendance_status)->toBe(AttendanceStatus::PRESENT);
    expect($record->late_minutes)->toBe(0);
    expect($record->worked_minutes)->toBe(420);
    expect($event->server_recorded_at->toIso8601String())->toBe($originalIn->toIso8601String());
});

it('prevents self-approval on leave, overtime, and attendance adjustments', function () {
    [$employee, , $supervisor, , $hrAdmin, , $loc] = createM5Fixtures();
    $annualType = LeaveType::where('code', 'ANNUAL')->firstOrFail();

    LeaveBalance::create([
        'employee_id' => $supervisor->id,
        'leave_type_id' => $annualType->id,
        'entitlement_days' => 12,
        'used_days' => 0,
        'available_days' => 12,
        'effective_year' => 2026,
    ]);

    $ownLeave = app(SubmitLeaveRequestAction::class)->execute(
        $supervisor,
        $annualType,
        CarbonImmutable::parse('2026-12-21'),
        CarbonImmutable::parse('2026-12-21'),
        'Self leave',
    );

    expect(Gate::forUser($supervisor->user)->allows('approve', $ownLeave))->toBeFalse();
    expect(fn () => app(ReviewLeaveRequestAction::class)->approve($ownLeave, $supervisor->user))
        ->toThrow(AuthorizationException::class);

    $ownOvertime = OvertimeRequest::create([
        'employee_id' => $supervisor->id,
        'requested_start_at' => '2026-12-16 18:00:00',
        'requested_end_at' => '2026-12-16 20:00:00',
        'requested_minutes' => 120,
        'reason' => 'Self OT',
        'status' => OvertimeRequestStatus::PENDING,
        'submitted_at' => now(),
    ]);

    expect(Gate::forUser($supervisor->user)->allows('approve', $ownOvertime))->toBeFalse();
    expect(fn () => app(ReviewOvertimeRequestAction::class)->approve($ownOvertime, $supervisor->user))
        ->toThrow(AuthorizationException::class);

    $record = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'work_date' => '2026-12-14',
        'attendance_status' => AttendanceStatus::ABSENT,
        'last_calculated_at' => now(),
    ]);

    $adj = app(RequestAttendanceAdjustmentAction::class)->execute(
        $record,
        $hrAdmin,
        ['attendance_status' => AttendanceStatus::PRESENT->value],
        'Requested by HR',
    );

    expect(Gate::forUser($hrAdmin)->allows('approve', $adj))->toBeFalse();
    expect(fn () => app(ReviewAttendanceAdjustmentAction::class)->approve($adj, $hrAdmin))
        ->toThrow(AuthorizationException::class);
});

it('enforces IDOR protection across leave/overtime requests and attachments', function () {
    [$employee, $device, , $unscopedSupervisor, , , $loc] = createM5Fixtures();
    $sickType = LeaveType::where('code', 'SICK')->firstOrFail();

    $leaveRequest = app(SubmitLeaveRequestAction::class)->execute(
        $employee,
        $sickType,
        CarbonImmutable::parse('2026-12-21'),
        CarbonImmutable::parse('2026-12-21'),
        'Fever',
        UploadedFile::fake()->create('doctor-note.pdf', 100, 'application/pdf'),
    );

    expect(Gate::forUser($unscopedSupervisor->user)->allows('approve', $leaveRequest))->toBeFalse();
    expect(Gate::forUser($unscopedSupervisor->user)->allows('viewAttachment', $leaveRequest))->toBeFalse();

    $otherEmployee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-IDOR-M5',
        'first_name' => 'Other',
        'last_name' => 'User',
        'email' => 'other.m5@example.com',
        'phone' => '081234599999',
        'department_id' => $unscopedSupervisor->department_id,
        'position_id' => $employee->position_id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);

    $otherToken = $otherEmployee->user->createToken('other')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$otherToken)
        ->getJson("/api/v1/leave/requests/{$leaveRequest->id}")
        ->assertForbidden();

    $this->withHeader('Authorization', 'Bearer '.$otherToken)
        ->postJson("/api/v1/leave/requests/{$leaveRequest->id}/cancel")
        ->assertForbidden();

    $signedAttachmentUrl = URL::temporarySignedRoute(
        'api.v1.leave.requests.attachment',
        now()->addMinutes(5),
        ['leaveRequest' => $leaveRequest->id],
    );

    $this->withHeader('Authorization', 'Bearer '.$otherToken)
        ->get($signedAttachmentUrl)
        ->assertForbidden();
});

it('writes audit logs with redacted sensitive keys and restricts AuditLogResource to admins', function () {
    [$employee, , $supervisor, , $hrAdmin, $sysAdmin] = createM5Fixtures();

    $log = app(AuditLoggerService::class)->log(
        action: 'TEST_REDACTION',
        entityType: User::class,
        entityId: $sysAdmin->id,
        beforeValues: ['password' => 'secret123', 'token' => 'abc', 'nested' => ['selfie' => 'raw', 'challenge_nonce' => 'n1']],
        afterValues: ['status' => 'active'],
        actor: $sysAdmin,
    );

    expect($log->before_values['password'])->toBe('[REDACTED]');
    expect($log->before_values['token'])->toBe('[REDACTED]');
    expect($log->before_values['nested']['selfie'])->toBe('[REDACTED]');
    expect($log->before_values['nested']['challenge_nonce'])->toBe('[REDACTED]');
    expect(AuditLog::count())->toBeGreaterThan(0);

    expect(Gate::forUser($sysAdmin)->allows('viewAny', AuditLog::class))->toBeTrue();
    expect(Gate::forUser($sysAdmin)->allows('create', AuditLog::class))->toBeFalse();
    expect(Gate::forUser($sysAdmin)->allows('update', $log))->toBeFalse();
    expect(Gate::forUser($sysAdmin)->allows('delete', $log))->toBeFalse();
    expect(Gate::forUser($hrAdmin)->allows('viewAny', AuditLog::class))->toBeFalse();
    expect(Gate::forUser($supervisor->user)->allows('viewAny', AuditLog::class))->toBeFalse();

    $this->actingAs($sysAdmin)
        ->get(AuditLogResource::getUrl('index'))
        ->assertOk();

    $this->actingAs($hrAdmin)
        ->get(AuditLogResource::getUrl('index'))
        ->assertForbidden();
});
