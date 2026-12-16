<?php

use App\Domain\Employees\Actions\CreateEmployeeAction;
use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Leave\Services\CalculateLeaveDaysService;
use App\Domain\Organization\Models\Company;
use App\Domain\Organization\Models\Department;
use App\Domain\Organization\Models\Holiday;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Models\WorkLocation;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('calculates leave days excluding weekends and holidays', function () {
    $this->seed(DatabaseSeeder::class);

    $company = Company::first();
    $dept = Department::create(['name' => 'Ops', 'code' => 'OPS-L1', 'is_active' => true]);
    $pos = Position::create(['name' => 'Staff', 'code' => 'STF-L1', 'is_active' => true]);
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
        'employee_number' => 'EMP-L1',
        'first_name' => 'Rina',
        'last_name' => 'Wati',
        'email' => 'rina@example.com',
        'phone' => '081211112222',
        'department_id' => $dept->id,
        'position_id' => $pos->id,
        'primary_work_location_id' => $loc->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]);

    // 2026-12-21 (Mon) to 2026-12-27 (Sun): 5 weekdays minus 1 holiday (Dec 25 Fri) = 4 days
    Holiday::create([
        'company_id' => $company->id,
        'name' => 'Christmas Day',
        'holiday_date' => '2026-12-25',
        'is_national' => true,
        'is_recurring' => true,
    ]);

    $days = app(CalculateLeaveDaysService::class)->execute(
        $employee,
        CarbonImmutable::parse('2026-12-21'),
        CarbonImmutable::parse('2026-12-27'),
    );

    expect($days)->toBe(4.0);
});
