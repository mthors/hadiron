<?php

use App\Domain\Attendance\Actions\RecordAttendanceAction;
use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Attendance\Services\AttendanceNonceService;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Employees\Actions\CreateEmployeeAction;
use App\Domain\Employees\Actions\RegisterDeviceAction;
use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Employees\Models\EmploymentRecord;
use App\Domain\Notifications\Contracts\PushNotificationDriverInterface;
use App\Domain\Notifications\Notifications\IncompleteAttendanceWarningNotification;
use App\Domain\Organization\Models\Company;
use App\Domain\Organization\Models\Department;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Overtime\Enums\OvertimeRecordStatus;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRecord;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Reporting\Enums\ExportFormat;
use App\Domain\Reporting\Enums\ExportStatus;
use App\Domain\Reporting\Enums\ReportType;
use App\Domain\Reporting\Jobs\GenerateReportExportJob;
use App\Domain\Reporting\Models\ReportExport;
use App\Domain\Reporting\Services\ReportQueryService;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Domain\Scheduling\Models\Shift;
use App\Filament\Resources\AuditLogs\Pages\ViewAuditLog;
use App\Filament\Resources\OvertimeRequests\Pages\ViewOvertimeRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('private');
});

function createM6Fixtures(): array
{
    Company::first()->update(['timezone' => 'Asia/Jakarta']);

    $engDept = Department::create(['name' => 'Engineering', 'code' => 'ENG-M6', 'is_active' => true]);
    $salesDept = Department::create(['name' => 'Sales', 'code' => 'SLS-M6', 'is_active' => true]);
    $pos = Position::create(['name' => 'Engineer', 'code' => 'POS-M6', 'is_active' => true]);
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
        'employee_number' => 'EMP-M6-1',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'email' => 'budi.m6@example.com',
        'phone' => '081234600001',
        'department_id' => $engDept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);

    $device = app(RegisterDeviceAction::class)->execute($employee, 'dev-m6-1', 'android', 'Pixel');
    $device->update(['fcm_token' => 'fcm-token-123']);

    $salesEmployee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-M6-2',
        'first_name' => '=CMD|calc',
        'last_name' => 'Sales',
        'email' => 'sales.m6@example.com',
        'phone' => '081234600002',
        'department_id' => $salesDept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);

    $supervisor = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-M6-SUP',
        'first_name' => 'Rudi',
        'last_name' => 'Lead',
        'email' => 'rudi.m6@example.com',
        'phone' => '081234600003',
        'department_id' => $engDept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);
    $supervisor->user->syncRoles(['Supervisor']);
    $engDept->update(['supervisor_employee_id' => $supervisor->id]);

    $hrAdmin = User::factory()->create();
    $hrAdmin->assignRole('HR Administrator');

    $sysAdmin = User::factory()->create();
    $sysAdmin->assignRole('System Administrator');

    $companyAdmin = User::factory()->create();
    $companyAdmin->assignRole('Company Administrator');

    return [$employee, $device, $salesEmployee, $supervisor, $hrAdmin, $sysAdmin, $companyAdmin, $engDept, $salesDept, $loc];
}

function makeM6Selfie(int $seed = 1): UploadedFile
{
    $image = imagecreatetruecolor(10, 10);
    $color = imagecolorallocate($image, ($seed * 31) % 255, ($seed * 61) % 255, ($seed * 89) % 255);
    imagefill($image, 0, 0, $color);
    ob_start();
    imagejpeg($image);
    $content = ob_get_clean();
    imagedestroy($image);

    return UploadedFile::fake()->createWithContent("selfie-m6-{$seed}.jpg", $content);
}

it('masks basic_salary as [RESTRICTED] in AuditLog for System Administrator without view_employee_salary', function () {
    [$employee, , , , $hrAdmin, $sysAdmin] = createM6Fixtures();

    $this->actingAs($hrAdmin);
    EmploymentRecord::create([
        'employee_id' => $employee->id,
        'employment_type' => 'PERMANENT',
        'start_date' => '2026-01-01',
        'basic_salary' => 18500000,
        'status' => 'ACTIVE',
    ]);

    $log = AuditLog::where('action', 'EMPLOYMENT_RECORD_CREATED')->firstOrFail();

    $maskedForSysAdmin = AuditLog::maskValuesFor($sysAdmin, $log->after_values);
    expect($maskedForSysAdmin['basic_salary'])->toBe('[RESTRICTED]');

    $unmaskedForHr = AuditLog::maskValuesFor($hrAdmin, $log->after_values);
    expect($unmaskedForHr['basic_salary'])->toBe(18500000);

    $this->actingAs($sysAdmin);
    Livewire::test(ViewAuditLog::class, ['record' => $log->id])
        ->assertSee('[RESTRICTED]')
        ->assertDontSee('18500000');
});

it('never leaks raw storage_path in OvertimeRequestResource and protects signed evidence URL', function () {
    [$employee, , $otherEmployee, , $hrAdmin] = createM6Fixtures();

    $overtimeRequest = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'requested_start_at' => '2026-12-16 18:00:00',
        'requested_end_at' => '2026-12-16 20:00:00',
        'requested_minutes' => 120,
        'reason' => 'Deploy',
        'status' => OvertimeRequestStatus::APPROVED,
        'submitted_at' => now(),
    ]);

    $secretPath = "overtime-evidence/{$employee->id}/secret-file.jpg";
    Storage::disk('private')->put($secretPath, 'fake-jpeg-bytes');

    OvertimeRecord::create([
        'overtime_request_id' => $overtimeRequest->id,
        'actual_start_at' => now(),
        'start_evidence_metadata' => ['storage_path' => $secretPath, 'checksum' => 'abc'],
        'status' => OvertimeRecordStatus::IN_PROGRESS,
    ]);

    $this->actingAs($hrAdmin);
    Livewire::test(ViewOvertimeRequest::class, ['record' => $overtimeRequest->id])
        ->assertDontSee($secretPath)
        ->assertSee('View Start Selfie');

    $signedUrl = URL::temporarySignedRoute('api.v1.overtime.requests.evidence', now()->addMinutes(5), [
        'overtimeRequest' => $overtimeRequest->id,
        'type' => 'start',
    ]);

    auth()->forgetGuards();
    $otherToken = $otherEmployee->user->createToken('other')->plainTextToken;
    $this->withHeader('Authorization', 'Bearer '.$otherToken)
        ->get($signedUrl)
        ->assertForbidden();

    auth()->forgetGuards();
    $ownToken = $employee->user->createToken('own')->plainTextToken;
    $this->withHeader('Authorization', 'Bearer '.$ownToken)
        ->get($signedUrl)
        ->assertOk();
});

it('generates XLSX, CSV, and PDF exports to private disk and neutralizes CSV formula injection', function () {
    [$employee, , $salesEmployee, , , , $companyAdmin] = createM6Fixtures();

    AttendanceRecord::create([
        'employee_id' => $salesEmployee->id,
        'work_date' => '2026-12-16',
        'attendance_status' => AttendanceStatus::PRESENT,
        'last_calculated_at' => now(),
    ]);

    foreach ([ExportFormat::CSV, ExportFormat::XLSX, ExportFormat::PDF] as $format) {
        $export = ReportExport::create([
            'requested_by' => $companyAdmin->id,
            'report_type' => ReportType::DAILY_ATTENDANCE,
            'format' => $format,
            'filters' => ['date_from' => '2026-12-01', 'date_to' => '2026-12-31'],
            'status' => ExportStatus::PENDING,
        ]);

        (new GenerateReportExportJob($export->id))->handle(app(ReportQueryService::class));

        $export->refresh();
        expect($export->status)->toBe(ExportStatus::COMPLETED);
        expect($export->storage_path)->not->toBeNull();
        expect(Storage::disk('private')->exists($export->storage_path))->toBeTrue();

        if ($format === ExportFormat::CSV) {
            $csvContent = Storage::disk('private')->get($export->storage_path);
            expect($csvContent)->toContain("'=CMD|calc Sales");
        }
    }

    $job = new GenerateReportExportJob('dummy');
    expect($job->neutralizeFormula("=CMD|'/C calc'!A0"))->toBe("'=CMD|'/C calc'!A0");
    expect($job->neutralizeFormula('+1+1'))->toBe("'+1+1");
    expect($job->neutralizeFormula('-1+1'))->toBe("'-1+1");
    expect($job->neutralizeFormula('@SUM(A1)'))->toBe("'@SUM(A1)");
});

it('scopes Supervisor reports strictly to their department and blocks export download IDOR', function () {
    [$employee, , $salesEmployee, $supervisor, $hrAdmin, , , $engDept, $salesDept] = createM6Fixtures();

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'work_date' => '2026-12-16',
        'attendance_status' => AttendanceStatus::PRESENT,
        'last_calculated_at' => now(),
    ]);

    AttendanceRecord::create([
        'employee_id' => $salesEmployee->id,
        'work_date' => '2026-12-16',
        'attendance_status' => AttendanceStatus::PRESENT,
        'last_calculated_at' => now(),
    ]);

    // Supervisor passes Sales department_id filter attempting bypass -> must return 0 rows
    $report = app(ReportQueryService::class)->build(
        $supervisor->user,
        ReportType::DAILY_ATTENDANCE,
        [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
            'department_id' => $salesDept->id,
        ],
    );

    expect($report['rows'])->toBeEmpty();

    // Supervisor querying without sales filter only sees Engineering employee
    $ownReport = app(ReportQueryService::class)->build(
        $supervisor->user,
        ReportType::DAILY_ATTENDANCE,
        ['date_from' => '2026-12-01', 'date_to' => '2026-12-31'],
    );
    expect(count($ownReport['rows']))->toBe(1);
    expect($ownReport['rows'][0][1])->toBe('EMP-M6-1');

    // Export download IDOR: User B gets 403 on User A's export
    $export = ReportExport::create([
        'requested_by' => $hrAdmin->id,
        'report_type' => ReportType::DAILY_ATTENDANCE,
        'format' => ExportFormat::CSV,
        'filters' => ['date_from' => '2026-12-01', 'date_to' => '2026-12-31'],
        'status' => ExportStatus::PENDING,
    ]);
    (new GenerateReportExportJob($export->id))->handle(app(ReportQueryService::class));

    $downloadUrl = URL::temporarySignedRoute('report-exports.download', now()->addMinutes(5), ['reportExport' => $export->id]);

    $this->actingAs($supervisor->user)
        ->get($downloadUrl)
        ->assertForbidden();

    $this->actingAs($hrAdmin)
        ->get($downloadUrl)
        ->assertOk();
});

it('records notifications without rolling back attendance transactions if push driver throws', function () {
    [$employee, $device, , , $hrAdmin, , , , , $loc] = createM6Fixtures();

    app()->bind(PushNotificationDriverInterface::class, function () {
        return new class implements PushNotificationDriverInterface
        {
            public function send(array $tokens, string $title, string $body, array $data = []): void
            {
                throw new RuntimeException('FCM outage');
            }
        };
    });

    $shift = Shift::create([
        'name' => 'Day',
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
        'break_duration_minutes' => 60,
        'grace_period_minutes' => 15,
        'required_work_minutes' => 420,
        'applicable_weekdays' => [1, 2, 3, 4, 5, 6, 7],
        'is_overnight' => false,
        'is_active' => true,
    ]);

    $schedule = EmployeeSchedule::create([
        'employee_id' => $employee->id,
        'shift_id' => $shift->id,
        'work_location_id' => $loc->id,
        'work_date' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
        'schedule_status' => ScheduleStatus::PUBLISHED,
        'published_at' => now(),
        'created_by' => $hrAdmin->id,
    ]);

    $nonce = app(AttendanceNonceService::class)->generate($employee->id);

    $result = app(RecordAttendanceAction::class)->execute(
        employee: $employee,
        eventType: AttendanceEventType::CLOCK_IN,
        selfie: makeM6Selfie(10),
        latitude: -6.2087634,
        longitude: 106.8455990,
        gpsAccuracyMeters: 10,
        idempotencyKey: 'idem-push-fail-1',
        challengeNonce: $nonce,
        deviceId: $device->id,
        scheduleId: $schedule->id,
    );

    expect($result['event']->validation_status)->toBe(ValidationStatus::ACCEPTED);
    expect(AttendanceEvent::where('idempotency_key', 'idem-push-fail-1')->exists())->toBeTrue();
    expect($employee->user->notifications()->count())->toBe(1);
});

it('serves employee notifications API and blocks reading another user notification', function () {
    [$employee, $device, $otherEmployee, , $hrAdmin, , , , , $loc] = createM6Fixtures();

    $shift = Shift::create([
        'name' => 'Day',
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
        'break_duration_minutes' => 60,
        'grace_period_minutes' => 15,
        'required_work_minutes' => 420,
        'applicable_weekdays' => [1, 2, 3, 4, 5, 6, 7],
        'is_overnight' => false,
        'is_active' => true,
    ]);

    $schedule = EmployeeSchedule::create([
        'employee_id' => $employee->id,
        'shift_id' => $shift->id,
        'work_location_id' => $loc->id,
        'work_date' => '2026-12-10',
        'schedule_status' => ScheduleStatus::PUBLISHED,
        'published_at' => now(),
        'created_by' => $hrAdmin->id,
    ]);

    $employee->user->notify(new IncompleteAttendanceWarningNotification($schedule));
    $notificationId = $employee->user->notifications()->firstOrFail()->id;

    $ownToken = $employee->user->createToken('own')->plainTextToken;
    $this->withHeader('Authorization', 'Bearer '.$ownToken)
        ->getJson('/api/v1/employee/notifications')
        ->assertOk()
        ->assertJsonPath('meta.unread_count', 1)
        ->assertJsonCount(1, 'data');

    // Other employee gets 404 when trying to mark another user's notification as read
    auth()->forgetGuards();
    $otherToken = $otherEmployee->user->createToken('other')->plainTextToken;
    $this->withHeader('Authorization', 'Bearer '.$otherToken)
        ->postJson("/api/v1/employee/notifications/{$notificationId}/read")
        ->assertStatus(404);

    auth()->forgetGuards();
    $this->withHeader('Authorization', 'Bearer '.$ownToken)
        ->postJson("/api/v1/employee/notifications/{$notificationId}/read")
        ->assertOk();

    expect($employee->user->unreadNotifications()->count())->toBe(0);
});

it('runs attendance:check-incomplete idempotently without duplicating warnings', function () {
    [$employee, $device, , , $hrAdmin, , , , , $loc] = createM6Fixtures();

    $yesterday = CarbonImmutable::now('Asia/Jakarta')->subDay()->toDateString();
    $shift = Shift::create([
        'name' => 'Day',
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
        'break_duration_minutes' => 60,
        'grace_period_minutes' => 15,
        'required_work_minutes' => 420,
        'applicable_weekdays' => [1, 2, 3, 4, 5, 6, 7],
        'is_overnight' => false,
        'is_active' => true,
    ]);

    $schedule = EmployeeSchedule::create([
        'employee_id' => $employee->id,
        'shift_id' => $shift->id,
        'work_location_id' => $loc->id,
        'work_date' => $yesterday,
        'schedule_status' => ScheduleStatus::PUBLISHED,
        'published_at' => now(),
        'created_by' => $hrAdmin->id,
    ]);

    AttendanceEvent::create([
        'employee_id' => $employee->id,
        'employee_schedule_id' => $schedule->id,
        'work_location_id' => $loc->id,
        'device_id' => $device->id,
        'event_type' => AttendanceEventType::CLOCK_IN,
        'source' => AttendanceSource::MOBILE,
        'server_recorded_at' => CarbonImmutable::parse("{$yesterday} 09:00:00", 'Asia/Jakarta')->utc(),
        'idempotency_key' => 'incomplete-cmd-in',
        'validation_status' => ValidationStatus::ACCEPTED,
    ]);

    $this->artisan('attendance:check-incomplete')->assertSuccessful();
    $this->artisan('attendance:check-incomplete')->assertSuccessful();

    $record = AttendanceRecord::where('employee_id', $employee->id)->where('work_date', $yesterday)->firstOrFail();
    expect($record->attendance_status)->toBe(AttendanceStatus::INCOMPLETE);
    expect($employee->user->notifications()->count())->toBe(1);
});
