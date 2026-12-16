<?php

use App\Domain\Employees\Actions\CreateEmployeeAction;
use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Organization\Models\Department;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Reporting\Enums\ExportFormat;
use App\Domain\Reporting\Enums\ExportStatus;
use App\Domain\Reporting\Enums\ReportType;
use App\Domain\Reporting\Models\ReportExport;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('private');
});

it('returns 200 ok from /health and /api/v1/health with security headers and no secret leaks', function () {
    $res = $this->get('/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);

    $res->assertHeader('X-Frame-Options', 'DENY');
    $res->assertHeader('X-Content-Type-Options', 'nosniff');
    $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('rejects unauthenticated requests to report export download even with a valid signature', function () {
    $user = User::factory()->create();
    $export = ReportExport::create([
        'requested_by' => $user->id,
        'report_type' => ReportType::DAILY_ATTENDANCE,
        'format' => ExportFormat::CSV,
        'status' => ExportStatus::COMPLETED,
        'storage_path' => 'report-exports/test.csv',
    ]);

    Storage::disk('private')->put('report-exports/test.csv', 'a,b,c');

    $signedUrl = URL::temporarySignedRoute('report-exports.download', now()->addMinutes(5), [
        'reportExport' => $export->id,
    ]);

    $response = $this->get($signedUrl);
    expect($response->status())->toBeIn([302, 401, 403]);
});

it('rejects invalid type values on overtime evidence route', function () {
    $dept = Department::create(['name' => 'Ops', 'code' => 'OPS-M7', 'is_active' => true]);
    $pos = Position::create(['name' => 'Staff', 'code' => 'STF-M7', 'is_active' => true]);
    $loc = WorkLocation::create([
        'name' => 'HQ',
        'address' => 'Jakarta',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'geofence_radius_meters' => 100,
        'maximum_gps_accuracy_meters' => 30,
        'flagged_accuracy_ceiling_meters' => 80,
    ]);

    $employee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-M7-1',
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'm7@example.com',
        'phone' => '081200007777',
        'department_id' => $dept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);

    $overtime = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'requested_start_at' => '2026-12-16 18:00:00',
        'requested_end_at' => '2026-12-16 20:00:00',
        'requested_minutes' => 120,
        'reason' => 'Test',
        'status' => OvertimeRequestStatus::APPROVED,
        'submitted_at' => now(),
    ]);

    $token = $employee->user->createToken('mobile')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("/api/v1/overtime/requests/{$overtime->id}/evidence/invalid")
        ->assertNotFound();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("/api/v1/overtime/requests/{$overtime->id}/evidence/../../etc/passwd")
        ->assertNotFound();
});

it('configures DomPDF with enable_remote disabled', function () {
    expect(config('dompdf.options.enable_remote'))->toBeFalse();
});

it('prunes expired report exports from private disk via storage:prune-expired', function () {
    $user = User::factory()->create();

    $expired = ReportExport::create([
        'requested_by' => $user->id,
        'report_type' => ReportType::DAILY_ATTENDANCE,
        'format' => ExportFormat::CSV,
        'status' => ExportStatus::COMPLETED,
        'storage_path' => 'report-exports/expired.csv',
        'expires_at' => now()->subDay(),
    ]);
    Storage::disk('private')->put('report-exports/expired.csv', 'old');

    $active = ReportExport::create([
        'requested_by' => $user->id,
        'report_type' => ReportType::DAILY_ATTENDANCE,
        'format' => ExportFormat::CSV,
        'status' => ExportStatus::COMPLETED,
        'storage_path' => 'report-exports/active.csv',
        'expires_at' => now()->addDays(5),
    ]);
    Storage::disk('private')->put('report-exports/active.csv', 'new');

    $this->artisan('storage:prune-expired')->assertSuccessful();

    expect(Storage::disk('private')->exists('report-exports/expired.csv'))->toBeFalse();
    expect($expired->refresh()->storage_path)->toBeNull();
    expect(Storage::disk('private')->exists('report-exports/active.csv'))->toBeTrue();
    expect($active->refresh()->storage_path)->toBe('report-exports/active.csv');
});

it('detects insecure production configuration via app:verify-production-config', function () {
    config([
        'app.env' => 'production',
        'app.debug' => true,
        'session.secure' => false,
    ]);

    $this->artisan('app:verify-production-config')->assertFailed();

    config([
        'app.env' => 'production',
        'app.debug' => false,
        'session.secure' => true,
    ]);

    $this->artisan('app:verify-production-config')->assertSuccessful();
});
