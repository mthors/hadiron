<?php

use App\Domain\Employees\Actions\ApproveDeviceAction;
use App\Domain\Employees\Actions\CreateEmployeeAction;
use App\Domain\Employees\Actions\RegisterDeviceAction;
use App\Domain\Employees\Actions\UpdateEmployeeAction;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmploymentRecord;
use App\Domain\Organization\Models\Department;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Models\WorkLocation;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\RelationManagers\EmploymentRecordsRelationManager;
use App\Filament\Resources\Holidays\HolidayResource;
use App\Filament\Resources\Positions\PositionResource;
use App\Filament\Resources\WorkLocations\WorkLocationResource;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function createOrgFixtures(): array
{
    $department = Department::create([
        'name' => 'Engineering',
        'code' => 'ENG-01',
        'is_active' => true,
    ]);

    $position = Position::create([
        'name' => 'Software Engineer',
        'code' => 'SWE-01',
        'is_active' => true,
    ]);

    $location = WorkLocation::create([
        'name' => 'Jakarta HQ',
        'address' => 'Jl. Sudirman No. 1, Jakarta',
        'latitude' => -6.2087634,
        'longitude' => 106.8455990,
        'geofence_radius_meters' => 100,
        'maximum_gps_accuracy_meters' => 30,
        'allow_low_accuracy_flag' => false,
        'flagged_accuracy_ceiling_meters' => 80,
        'is_active' => true,
    ]);

    return [$department, $position, $location];
}

it('enforces unique employee_number and coordinate check constraints on PostgreSQL', function () {
    [$department, $position, $location] = createOrgFixtures();

    app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-0001',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'email' => 'budi@example.com',
        'phone' => '081234567890',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]);

    expect(fn () => Employee::create([
        'employee_number' => 'EMP-0001',
        'first_name' => 'Duplicate',
        'last_name' => 'User',
        'email' => 'dup@example.com',
        'phone' => '081234567891',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]))->toThrow(QueryException::class);

    expect(fn () => WorkLocation::create([
        'name' => 'Invalid Latitude',
        'address' => 'Nowhere',
        'latitude' => 95.0,
        'longitude' => 106.8,
        'geofence_radius_meters' => 100,
        'maximum_gps_accuracy_meters' => 30,
        'flagged_accuracy_ceiling_meters' => 80,
    ]))->toThrow(QueryException::class);

    expect(fn () => WorkLocation::create([
        'name' => 'Invalid Longitude',
        'address' => 'Nowhere',
        'latitude' => -6.2,
        'longitude' => 185.0,
        'geofence_radius_meters' => 100,
        'maximum_gps_accuracy_meters' => 30,
        'flagged_accuracy_ceiling_meters' => 80,
    ]))->toThrow(QueryException::class);

    expect(fn () => WorkLocation::create([
        'name' => 'Invalid Radius',
        'address' => 'Nowhere',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'geofence_radius_meters' => 0,
        'maximum_gps_accuracy_meters' => 30,
        'flagged_accuracy_ceiling_meters' => 80,
    ]))->toThrow(QueryException::class);
});

it('revokes Sanctum tokens, devices, and panel access when employee becomes inactive', function () {
    Route::middleware('auth:sanctum')->get('/api/test-auth-ping', fn () => ['ok' => true]);

    [$department, $position, $location] = createOrgFixtures();

    $employee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-0002',
        'first_name' => 'Siti',
        'last_name' => 'Aminah',
        'email' => 'siti@example.com',
        'phone' => '081234567892',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);

    $user = $employee->user;
    expect($user)->not->toBeNull();
    expect($user->status)->toBe('active');
    expect($user->hasRole('Employee'))->toBeTrue();

    $plainTextToken = $user->createToken('mobile-app')->plainTextToken;
    $device = app(RegisterDeviceAction::class)->execute($employee, 'device-abc-1', 'android', 'Pixel 8');
    expect($device->status)->toBe(DeviceStatus::ACTIVE);

    $this->withHeader('Authorization', 'Bearer '.$plainTextToken)
        ->getJson('/api/test-auth-ping')
        ->assertOk();

    app(UpdateEmployeeAction::class)->execute($employee, [
        'employment_status' => EmploymentStatus::TERMINATED->value,
        'termination_date' => '2026-12-16',
    ]);

    $user->refresh();
    $device->refresh();

    expect($user->status)->toBe('inactive');
    expect($user->tokens()->count())->toBe(0);
    expect($device->status)->toBe(DeviceStatus::REVOKED);
    expect($device->revoked_at)->not->toBeNull();
});

it('blocks inactive users from authenticating via Sanctum or Filament panel', function () {
    Route::middleware('auth:sanctum')->get('/api/test-inactive-ping', fn () => ['ok' => true]);

    $inactiveUser = User::factory()->create(['status' => 'inactive']);
    $inactiveUser->assignRole('Company Administrator');
    $inactiveToken = $inactiveUser->createToken('blocked')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$inactiveToken)
        ->getJson('/api/test-inactive-ping')
        ->assertUnauthorized();

    $this->withoutHeader('Authorization')
        ->actingAs($inactiveUser)
        ->get('/admin')
        ->assertForbidden();
});

it('scopes Supervisor to their assigned or managed department employees only', function () {
    [$engDept, $position, $location] = createOrgFixtures();
    $hrDept = Department::create([
        'name' => 'Human Resources',
        'code' => 'HR-01',
        'is_active' => true,
    ]);

    $supervisorEmployee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-SUP-1',
        'first_name' => 'Rudi',
        'last_name' => 'Hartono',
        'email' => 'rudi@example.com',
        'phone' => '081200000001',
        'department_id' => $engDept->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ], createUserAccount: true);

    $supervisorUser = $supervisorEmployee->user;
    $supervisorUser->syncRoles(['Supervisor']);

    $engDept->update(['supervisor_employee_id' => $supervisorEmployee->id]);

    $directReport = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-SUB-1',
        'first_name' => 'Andi',
        'last_name' => 'Wijaya',
        'email' => 'andi@example.com',
        'phone' => '081200000002',
        'department_id' => $hrDept->id,
        'position_id' => $position->id,
        'supervisor_employee_id' => $supervisorEmployee->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]);

    $deptMember = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-ENG-2',
        'first_name' => 'Dewi',
        'last_name' => 'Lestari',
        'email' => 'dewi@example.com',
        'phone' => '081200000003',
        'department_id' => $engDept->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]);

    $otherDeptEmployee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-HR-2',
        'first_name' => 'Tono',
        'last_name' => 'Prabowo',
        'email' => 'tono@example.com',
        'phone' => '081200000004',
        'department_id' => $hrDept->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]);

    expect(Gate::forUser($supervisorUser)->allows('view', $directReport))->toBeTrue();
    expect(Gate::forUser($supervisorUser)->allows('view', $deptMember))->toBeTrue();
    expect(Gate::forUser($supervisorUser)->allows('view', $otherDeptEmployee))->toBeFalse();

    $this->actingAs($supervisorUser);
    $scopedIds = EmployeeResource::getEloquentQuery()->pluck('id')->all();

    expect($scopedIds)->toContain($directReport->id, $deptMember->id);
    expect($scopedIds)->not->toContain($otherDeptEmployee->id);
});

it('hides basic_salary from serialization and restricts it from Supervisor and System Administrator', function () {
    [$department, $position, $location] = createOrgFixtures();

    $employee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-SAL-1',
        'first_name' => 'Maya',
        'last_name' => 'Putri',
        'email' => 'maya@example.com',
        'phone' => '081200000010',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]);

    $record = EmploymentRecord::create([
        'employee_id' => $employee->id,
        'employment_type' => 'PERMANENT',
        'contract_number' => 'PKWTT-001',
        'start_date' => '2026-01-01',
        'basic_salary' => 15000000,
        'status' => 'ACTIVE',
    ]);

    expect($record->toArray())->not->toHaveKey('basic_salary');
    expect($record->basic_salary)->toBe(15000000);

    $sysAdmin = User::factory()->create();
    $sysAdmin->assignRole('System Administrator');

    $supervisor = User::factory()->create();
    $supervisor->assignRole('Supervisor');

    $hrAdmin = User::factory()->create();
    $hrAdmin->assignRole('HR Administrator');

    expect(Gate::forUser($sysAdmin)->allows('viewSalary', EmploymentRecord::class))->toBeFalse();
    expect(Gate::forUser($supervisor)->allows('viewSalary', EmploymentRecord::class))->toBeFalse();
    expect(Gate::forUser($hrAdmin)->allows('viewSalary', EmploymentRecord::class))->toBeTrue();

    $this->actingAs($sysAdmin);
    Livewire::test(EmploymentRecordsRelationManager::class, [
        'ownerRecord' => $employee,
        'pageClass' => \App\Filament\Resources\Employees\Pages\EditEmployee::class,
    ])
        ->assertTableColumnHidden('basic_salary');

    $this->actingAs($hrAdmin);
    Livewire::test(EmploymentRecordsRelationManager::class, [
        'ownerRecord' => $employee,
        'pageClass' => \App\Filament\Resources\Employees\Pages\EditEmployee::class,
    ])
        ->assertTableColumnVisible('basic_salary');
});

it('enforces max_active_devices = 1 and atomically revokes previous device on approval', function () {
    [$department, $position, $location] = createOrgFixtures();

    $employee = app(CreateEmployeeAction::class)->execute([
        'employee_number' => 'EMP-DEV-1',
        'first_name' => 'Eko',
        'last_name' => 'Prasetyo',
        'email' => 'eko@example.com',
        'phone' => '081200000020',
        'department_id' => $department->id,
        'position_id' => $position->id,
        'primary_work_location_id' => $location->id,
        'employment_status' => EmploymentStatus::ACTIVE->value,
        'hire_date' => '2026-01-01',
    ]);

    $approver = User::factory()->create();
    $approver->assignRole('HR Administrator');

    $registerAction = app(RegisterDeviceAction::class);
    $approveAction = app(ApproveDeviceAction::class);

    $firstDevice = $registerAction->execute($employee, 'dev-uuid-1', 'android', 'Samsung S24');
    expect($firstDevice->status)->toBe(DeviceStatus::ACTIVE);

    $secondDevice = $registerAction->execute($employee, 'dev-uuid-2', 'ios', 'iPhone 16');
    expect($secondDevice->status)->toBe(DeviceStatus::PENDING_APPROVAL);

    expect($employee->devices()->where('status', DeviceStatus::ACTIVE->value)->count())->toBe(1);

    $approveAction->execute($secondDevice, $approver);

    $firstDevice->refresh();
    $secondDevice->refresh();

    expect($firstDevice->status)->toBe(DeviceStatus::REVOKED);
    expect($firstDevice->revoked_at)->not->toBeNull();
    expect($secondDevice->status)->toBe(DeviceStatus::ACTIVE);
    expect($secondDevice->approved_by)->toBe($approver->id);
    expect($secondDevice->approved_at)->not->toBeNull();
    expect($employee->devices()->where('status', DeviceStatus::ACTIVE->value)->count())->toBe(1);
});

it('allows HR Administrator to access Organization and Employee Filament resources', function () {
    $hrAdmin = User::factory()->create();
    $hrAdmin->assignRole('HR Administrator');

    $this->actingAs($hrAdmin);

    $this->get(DepartmentResource::getUrl('index'))->assertOk();
    $this->get(PositionResource::getUrl('index'))->assertOk();
    $this->get(WorkLocationResource::getUrl('index'))->assertOk();
    $this->get(HolidayResource::getUrl('index'))->assertOk();
    $this->get(EmployeeResource::getUrl('index'))->assertOk();
});
