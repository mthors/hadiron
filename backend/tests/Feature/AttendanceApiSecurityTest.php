<?php

use App\Domain\Attendance\Actions\RecalculateAttendanceRecordAction;
use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceEvidence;
use App\Domain\Employees\Actions\CreateEmployeeAction;
use App\Domain\Employees\Actions\RegisterDeviceAction;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Organization\Models\Company;
use App\Domain\Organization\Models\Department;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Domain\Scheduling\Models\Shift;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('private');
});

function createAttendanceApiFixture(): array
{
    $company = Company::first();
    $company->update(['timezone' => 'Asia/Jakarta']);

    $department = Department::create([
        'name' => 'Engineering',
        'code' => 'ENG-M3',
        'is_active' => true,
    ]);

    $position = Position::create([
        'name' => 'Developer',
        'code' => 'DEV-M3',
        'is_active' => true,
    ]);

    $location = WorkLocation::create([
        'name' => 'Jakarta HQ',
        'address' => 'Jl. Sudirman No. 1',
        'latitude' => -6.2087634,
        'longitude' => 106.8455990,
        'geofence_radius_meters' => 100,
        'maximum_gps_accuracy_meters' => 30,
        'allow_low_accuracy_flag' => false,
        'flagged_accuracy_ceiling_meters' => 80,
        'is_active' => true,
    ]);

    $creator = User::factory()->create();

    $employee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-M3-001',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'email' => 'budi.m3@example.com',
        'phone' => '081234567800',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true, password: 'secret-password');

    $device = app(RegisterDeviceAction::class)->execute(
        $employee,
        'device-m3-001',
        'android',
        'Pixel 9',
    );

    $shift = Shift::create([
        'name' => 'Regular Day',
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
        'break_duration_minutes' => 60,
        'grace_period_minutes' => 15,
        'required_work_minutes' => 420,
        'applicable_weekdays' => [1, 2, 3, 4, 5, 6, 7],
        'is_overnight' => false,
        'is_active' => true,
    ]);

    $todayLocal = CarbonImmutable::now('Asia/Jakarta')->toDateString();

    $schedule = EmployeeSchedule::create([
        'employee_id' => $employee->id,
        'shift_id' => $shift->id,
        'work_location_id' => $location->id,
        'work_date' => $todayLocal,
        'schedule_status' => ScheduleStatus::PUBLISHED,
        'published_at' => now(),
        'created_by' => $creator->id,
    ]);

    return [$employee, $device, $schedule, $location, $department, $position];
}

function makeFakeSelfie(string $name = 'selfie1.jpg', int $seed = 1): UploadedFile
{
    $image = imagecreatetruecolor(10, 10);
    $color = imagecolorallocate($image, ($seed * 37) % 255, ($seed * 73) % 255, ($seed * 109) % 255);
    imagefill($image, 0, 0, $color);
    ob_start();
    imagejpeg($image);
    $content = ob_get_clean();
    imagedestroy($image);

    return UploadedFile::fake()->createWithContent($name, $content);
}

it('records valid clock-in and clock-out via API v1 and calculates attendance_records', function () {
    [$employee, $device, $schedule] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $todayRes = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->assertOk()
        ->assertJsonPath('success', true);

    $nonce1 = $todayRes->json('data.challenge_nonce');

    $clockInRes = $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('in.jpg', 1),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-in-1',
            'challenge_nonce' => $nonce1,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.event.validation_status', 'ACCEPTED')
        ->assertJsonPath('data.record.attendance_status', AttendanceStatus::INCOMPLETE->value);

    expect($clockInRes->json('data.event'))->not->toHaveKey('storage_path');

    $nonce2 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-out', [
            'selfie' => makeFakeSelfie('out.jpg', 2),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-out-1',
            'challenge_nonce' => $nonce2,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.event.validation_status', 'ACCEPTED');

    expect(AttendanceEvent::where('employee_id', $employee->id)->count())->toBe(2);
    expect(AttendanceEvidence::count())->toBe(2);
});

it('rejects outside-geofence and poor-gps-accuracy punches', function () {
    [$employee, $device, $schedule] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $nonce1 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    // Outside geofence (~1 km away)
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('far.jpg', 3),
            'latitude' => -6.2187634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-far',
            'challenge_nonce' => $nonce1,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonPath('errors.rejection_reason.0', 'OUTSIDE_GEOFENCE');

    $nonce2 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    // Poor GPS accuracy (50m > 30m max, fallback disabled)
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('poorgps.jpg', 4),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 50,
            'idempotency_key' => 'idem-poor-gps',
            'challenge_nonce' => $nonce2,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonPath('errors.rejection_reason.0', 'GPS_ACCURACY_TOO_LOW');
});

it('rejects missing, invalid, or reused challenge_nonce', function () {
    [$employee, $device, $schedule] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $nonce = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    // Invalid nonce
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('badnonce.jpg', 5),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-bad-nonce',
            'challenge_nonce' => 'invalid-nonce-value',
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    // Valid first use
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('goodnonce.jpg', 6),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-good-nonce',
            'challenge_nonce' => $nonce,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    // Replay same nonce on clock-out => rejected
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-out', [
            'selfie' => makeFakeSelfie('reusednonce.jpg', 7),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-reused-nonce',
            'challenge_nonce' => $nonce,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);
});

it('rejects duplicate selfie SHA-256 checksum on a second event', function () {
    [$employee, $device, $schedule] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $nonce1 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('dup1.jpg', 10),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-dup-selfie-1',
            'challenge_nonce' => $nonce1,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $nonce2 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-out', [
            'selfie' => makeFakeSelfie('dup2.jpg', 10),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-dup-selfie-2',
            'challenge_nonce' => $nonce2,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonPath('errors.rejection_reason.0', 'DUPLICATE_SELFIE_CHECKSUM');
});

it('rejects mock location and impossible travel speed', function () {
    [$employee, $device, $schedule, $location] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $nonce1 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    // Mock location
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('mock.jpg', 11),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-mock',
            'challenge_nonce' => $nonce1,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
            'device_metadata' => ['is_mock_location' => true],
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonPath('errors.rejection_reason.0', 'MOCK_LOCATION_DETECTED');

    // Seed a prior accepted event 1 minute ago in Surabaya (~660 km away)
    AttendanceEvent::create([
        'employee_id' => $employee->id,
        'employee_schedule_id' => null,
        'work_location_id' => $location->id,
        'device_id' => $device->id,
        'event_type' => AttendanceEventType::CLOCK_IN,
        'source' => AttendanceSource::MOBILE,
        'server_recorded_at' => now()->subMinute(),
        'latitude' => -7.2574719,
        'longitude' => 112.7520883,
        'gps_accuracy_meters' => 10,
        'calculated_distance_meters' => 0,
        'idempotency_key' => 'prior-surabaya',
        'validation_status' => ValidationStatus::ACCEPTED,
    ]);

    $nonce2 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('travel.jpg', 12),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-travel',
            'challenge_nonce' => $nonce2,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonPath('errors.rejection_reason.0', 'IMPOSSIBLE_TRAVEL_SPEED');
});

it('enforces idempotency and state rules for clock-in and clock-out', function () {
    [$employee, $device, $schedule] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    // Clock-out without clock-in => rejected
    $nonce0 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-out', [
            'selfie' => makeFakeSelfie('out0.jpg', 20),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-out-early',
            'challenge_nonce' => $nonce0,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    // Valid clock-in
    $nonce1 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('in1.jpg', 21),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-same-key',
            'challenge_nonce' => $nonce1,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    // Idempotent replay with same idempotency_key => returns 200 without duplicating
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('in1-replay.jpg', 22),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-same-key',
            'challenge_nonce' => 'ignored-on-replay',
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.idempotent_replay', true);

    expect(AttendanceEvent::where('employee_id', $employee->id)->count())->toBe(1);

    // Duplicate clock-in with different idempotency_key => rejected
    $nonce2 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('in2.jpg', 23),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-dup-clock-in',
            'challenge_nonce' => $nonce2,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);
});

it('prevents revoked or pending-approval devices from clocking in', function () {
    [$employee, $activeDevice, $schedule] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $pendingDevice = app(RegisterDeviceAction::class)->execute(
        $employee,
        'device-pending',
        'ios',
        'iPhone 15',
    );
    expect($pendingDevice->status)->toBe(DeviceStatus::PENDING_APPROVAL);

    $nonce1 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('pending.jpg', 30),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-pending-dev',
            'challenge_nonce' => $nonce1,
            'device_id' => $pendingDevice->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    $activeDevice->update(['status' => DeviceStatus::REVOKED, 'revoked_at' => now()]);

    $nonce2 = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('revoked.jpg', 31),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-revoked-dev',
            'challenge_nonce' => $nonce2,
            'device_id' => $activeDevice->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);
});

it('enforces IDOR protection on private evidence signed URLs', function () {
    [$employee, $device, $schedule, $location, $department, $position] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $nonce = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->json('data.challenge_nonce');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('idor.jpg', 40),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-idor',
            'challenge_nonce' => $nonce,
            'device_id' => $device->id,
            'schedule_id' => $schedule->id,
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $evidence = AttendanceEvidence::firstOrFail();
    $signedUrl = URL::temporarySignedRoute('api.v1.evidence.view', now()->addMinutes(5), ['evidence' => $evidence->id]);

    // Owning employee can view
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->get($signedUrl)
        ->assertOk();

    // Another employee gets 403
    auth()->forgetGuards();
    $otherEmployee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-OTHER-1',
        'first_name' => 'Other',
        'last_name' => 'Person',
        'email' => 'other@example.com',
        'phone' => '081200000099',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);
    $otherToken = $otherEmployee->user->createToken('other')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$otherToken)
        ->get($signedUrl)
        ->assertForbidden();

    // Unscoped Supervisor (different department, not supervising this employee) gets 403
    auth()->forgetGuards();
    $otherDept = Department::create(['name' => 'Sales', 'code' => 'SLS-1', 'is_active' => true]);
    $unscopedSup = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-SUP-OTHER',
        'first_name' => 'Sales',
        'last_name' => 'Lead',
        'email' => 'saleslead@example.com',
        'phone' => '081200000098',
        'department_id' => $otherDept->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);
    $unscopedSup->user->syncRoles(['Supervisor']);
    $unscopedToken = $unscopedSup->user->createToken('sup')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$unscopedToken)
        ->get($signedUrl)
        ->assertForbidden();

    // HR Administrator can view
    auth()->forgetGuards();
    $hrAdmin = User::factory()->create();
    $hrAdmin->assignRole('HR Administrator');
    $hrToken = $hrAdmin->createToken('hr')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$hrToken)
        ->get($signedUrl)
        ->assertOk();
});

it('rate limits /api/v1/auth/login after 5 attempts', function () {
    [$employee] = createAttendanceApiFixture();

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'identifier' => $employee->email,
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    $this->postJson('/api/v1/auth/login', [
        'identifier' => $employee->email,
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

it('returns public server-info and authenticated employee profile and schedule without basic_salary', function () {
    [$employee, $device, $schedule] = createAttendanceApiFixture();

    \App\Domain\Employees\Models\EmploymentRecord::create([
        'employee_id' => $employee->id,
        'employment_type' => 'PERMANENT',
        'contract_number' => 'PKWTT-M4-1',
        'start_date' => '2026-01-01',
        'basic_salary' => 12000000,
        'status' => 'ACTIVE',
    ]);

    $this->getJson('/api/v1/server-info')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.api_version', 'v1')
        ->assertJsonPath('data.timezone', 'Asia/Jakarta');

    $token = $employee->user->createToken('mobile')->plainTextToken;

    $profileRes = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/employee/profile')
        ->assertOk()
        ->assertJsonPath('data.employee_number', 'EMP-M3-001');

    expect(json_encode($profileRes->json()))->not->toContain('basic_salary');
    expect(json_encode($profileRes->json()))->not->toContain('12000000');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/employee/schedule')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $schedule->id);
});

it('resolves open overnight prior-day schedule on /attendance/today and rejects foreign schedule_id', function () {
    [$employee, $device, $todaySchedule, $location, $department, $position] = createAttendanceApiFixture();
    $token = $employee->user->createToken('mobile')->plainTextToken;

    $yesterday = CarbonImmutable::now('Asia/Jakarta')->subDay()->toDateString();
    $nightShift = Shift::create([
        'name' => 'Night',
        'start_time' => '23:00:00',
        'end_time' => '07:00:00',
        'break_duration_minutes' => 60,
        'grace_period_minutes' => 15,
        'required_work_minutes' => 420,
        'applicable_weekdays' => [1, 2, 3, 4, 5, 6, 7],
        'is_overnight' => true,
        'is_active' => true,
    ]);

    $openPriorSchedule = EmployeeSchedule::create([
        'employee_id' => $employee->id,
        'shift_id' => $nightShift->id,
        'work_location_id' => $location->id,
        'work_date' => $yesterday,
        'schedule_status' => ScheduleStatus::PUBLISHED,
        'published_at' => now(),
        'created_by' => $employee->user_id,
    ]);

    AttendanceEvent::create([
        'employee_id' => $employee->id,
        'employee_schedule_id' => $openPriorSchedule->id,
        'work_location_id' => $location->id,
        'device_id' => $device->id,
        'event_type' => AttendanceEventType::CLOCK_IN,
        'source' => AttendanceSource::MOBILE,
        'server_recorded_at' => now()->subHours(6),
        'idempotency_key' => 'open-prior-in',
        'validation_status' => ValidationStatus::ACCEPTED,
    ]);

    $todayRes = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/attendance/today')
        ->assertOk()
        ->assertJsonPath('data.schedule.id', $openPriorSchedule->id)
        ->assertJsonPath('data.work_date', $yesterday);

    $nonce = $todayRes->json('data.challenge_nonce');

    // Foreign employee's schedule_id must be rejected
    $otherEmployee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-FOREIGN-1',
        'first_name' => 'Foreign',
        'last_name' => 'User',
        'email' => 'foreign@example.com',
        'phone' => '081200000888',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);

    $foreignSchedule = EmployeeSchedule::create([
        'employee_id' => $otherEmployee->id,
        'shift_id' => $nightShift->id,
        'work_location_id' => $location->id,
        'work_date' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
        'schedule_status' => ScheduleStatus::PUBLISHED,
        'published_at' => now(),
        'created_by' => $employee->user_id,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->post('/api/v1/attendance/clock-in', [
            'selfie' => makeFakeSelfie('foreign-sched.jpg', 55),
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'gps_accuracy_meters' => 10,
            'idempotency_key' => 'idem-foreign-sched',
            'challenge_nonce' => $nonce,
            'device_id' => $device->id,
            'schedule_id' => $foreignSchedule->id,
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    expect(AttendanceEvent::where('idempotency_key', 'idem-foreign-sched')->exists())->toBeFalse();
});
