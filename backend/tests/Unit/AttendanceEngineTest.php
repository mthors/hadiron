<?php

use App\Domain\Attendance\Actions\RecalculateAttendanceRecordAction;
use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Services\GeofenceValidatorService;
use App\Domain\Employees\Actions\CreateEmployeeAction;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('calculates haversine distance and validates conservative geofence and indoor fallback', function () {
    $validator = new GeofenceValidatorService();

    $location = new WorkLocation([
        'latitude' => -6.2087634,
        'longitude' => 106.8455990,
        'geofence_radius_meters' => 100,
        'maximum_gps_accuracy_meters' => 30,
        'allow_low_accuracy_flag' => false,
        'flagged_accuracy_ceiling_meters' => 80,
    ]);

    // Same point, 10m accuracy => distance ~0 + 10 <= 100 => ACCEPTED
    $accepted = $validator->validate($location, -6.2087634, 106.8455990, 10.0);
    expect($accepted->status)->toBe(ValidationStatus::ACCEPTED);
    expect($accepted->distanceMeters)->toBe(0.0);

    // Conservative check: ~85m away + 20m accuracy = 105m > 100m => REJECTED
    $conservativeReject = $validator->validate($location, -6.2080000, 106.8455990, 20.0);
    expect($conservativeReject->status)->toBe(ValidationStatus::REJECTED);
    expect($conservativeReject->rejectionReason)->toBe('OUTSIDE_GEOFENCE');

    // Poor GPS accuracy (50m > 30m) with fallback disabled => REJECTED
    $poorGpsReject = $validator->validate($location, -6.2087634, 106.8455990, 50.0);
    expect($poorGpsReject->status)->toBe(ValidationStatus::REJECTED);
    expect($poorGpsReject->rejectionReason)->toBe('GPS_ACCURACY_TOO_LOW');

    // Poor GPS accuracy (50m <= 80m) with indoor fallback enabled => ACCEPTED_FLAGGED
    $location->allow_low_accuracy_flag = true;
    $flagged = $validator->validate($location, -6.2087634, 106.8455990, 50.0);
    expect($flagged->status)->toBe(ValidationStatus::ACCEPTED_FLAGGED);
    expect($flagged->rejectionReason)->toBe('LOW_GPS_ACCURACY_FLAGGED');
});

it('calculates overnight shift across midnight, grace period, late, early, and worked minutes', function () {
    $this->seed(DatabaseSeeder::class);
    Company::first()->update(['timezone' => 'Asia/Jakarta']);

    $dept = Department::create(['name' => 'Ops', 'code' => 'OPS-1', 'is_active' => true]);
    $pos = Position::create(['name' => 'Operator', 'code' => 'OP-1', 'is_active' => true]);
    $loc = WorkLocation::create([
        'name' => 'Plant 1',
        'address' => 'Bekasi',
        'latitude' => -6.2,
        'longitude' => 106.9,
        'geofence_radius_meters' => 100,
        'maximum_gps_accuracy_meters' => 30,
        'flagged_accuracy_ceiling_meters' => 80,
    ]);

    $creator = User::factory()->create();
    $employee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-NIGHT-1',
        'first_name' => 'Agus',
        'last_name' => 'Setiawan',
        'email' => 'agus@example.com',
        'phone' => '081299990001',
        'department_id' => $dept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]);

    // Overnight shift: 23:00 - 07:00 (Asia/Jakarta), 60m break, 15m grace
    $overnightShift = Shift::create([
        'name' => 'Night Shift',
        'start_time' => '23:00:00',
        'end_time' => '07:00:00',
        'break_duration_minutes' => 60,
        'grace_period_minutes' => 15,
        'required_work_minutes' => 420,
        'applicable_weekdays' => [1, 2, 3, 4, 5],
        'is_overnight' => true,
        'is_active' => true,
    ]);

    $schedule = EmployeeSchedule::create([
        'employee_id' => $employee->id,
        'shift_id' => $overnightShift->id,
        'work_location_id' => $loc->id,
        'work_date' => '2026-12-15',
        'schedule_status' => ScheduleStatus::PUBLISHED,
        'published_at' => now(),
        'created_by' => $creator->id,
    ]);

    // Clock in at 2026-12-15 23:10 Asia/Jakarta (within 15m grace => 0 late)
    AttendanceEvent::create([
        'employee_id' => $employee->id,
        'employee_schedule_id' => $schedule->id,
        'work_location_id' => $loc->id,
        'event_type' => AttendanceEventType::CLOCK_IN,
        'source' => AttendanceSource::MOBILE,
        'server_recorded_at' => CarbonImmutable::parse('2026-12-15 23:10:00', 'Asia/Jakarta')->utc(),
        'idempotency_key' => 'night-in-1',
        'validation_status' => ValidationStatus::ACCEPTED,
    ]);

    // Clock out at 2026-12-16 07:00 Asia/Jakarta (on time => 0 early, 470 gross - 60 break = 410 worked)
    AttendanceEvent::create([
        'employee_id' => $employee->id,
        'employee_schedule_id' => $schedule->id,
        'work_location_id' => $loc->id,
        'event_type' => AttendanceEventType::CLOCK_OUT,
        'source' => AttendanceSource::MOBILE,
        'server_recorded_at' => CarbonImmutable::parse('2026-12-16 07:00:00', 'Asia/Jakarta')->utc(),
        'idempotency_key' => 'night-out-1',
        'validation_status' => ValidationStatus::ACCEPTED,
    ]);

    $record = app(RecalculateAttendanceRecordAction::class)->execute($schedule);

    expect($record->work_date->toDateString())->toBe('2026-12-15');
    expect($record->late_minutes)->toBe(0);
    expect($record->early_departure_minutes)->toBe(0);
    expect($record->worked_minutes)->toBe(410);
    expect($record->attendance_status)->toBe(AttendanceStatus::PRESENT);
});
