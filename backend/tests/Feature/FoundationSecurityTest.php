<?php

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Organization\Models\Company;
use App\Filament\Resources\Companies\CompanyResource;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('runs migrations and seeders cleanly on PostgreSQL with UUID primary keys', function () {
    expect(DB::getDriverName())->toBe('pgsql');
    expect(config('app.timezone'))->toBe('UTC');

    $roles = [
        'System Administrator',
        'Company Administrator',
        'HR Administrator',
        'Supervisor',
        'Employee',
    ];

    foreach ($roles as $roleName) {
        $role = Role::where('name', $roleName)->first();
        expect($role)->not->toBeNull();
        expect(Str::isUuid((string) $role->id))->toBeTrue();
    }

    $permission = Permission::where('name', 'view_employee_salary')->first();
    expect($permission)->not->toBeNull();
    expect(Str::isUuid((string) $permission->id))->toBeTrue();

    $company = Company::first();
    expect($company)->not->toBeNull();
    expect(Str::isUuid((string) $company->id))->toBeTrue();
    expect($company->timezone)->toBe('Asia/Jakarta');
    expect($company->locale)->toBe('id-ID');
    expect($company->currency)->toBe('IDR');

    $user = User::factory()->create();
    expect(Str::isUuid((string) $user->id))->toBeTrue();
    expect($user->status)->toBe('active');
});

it('allows Company Administrator and System Administrator to access Filament panel and Company settings', function (string $roleName) {
    $user = User::factory()->create();
    $user->assignRole($roleName);

    $company = Company::first();

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk();

    $this->actingAs($user)
        ->get(CompanyResource::getUrl('index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(CompanyResource::getUrl('edit', ['record' => $company]))
        ->assertOk();
})->with([
    'Company Administrator',
    'System Administrator',
]);

it('returns 403 for unauthorized roles on restricted admin resources', function (string $roleName) {
    $user = User::factory()->create();
    $user->assignRole($roleName);

    $company = Company::first();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($user)
        ->get(CompanyResource::getUrl('index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(CompanyResource::getUrl('edit', ['record' => $company]))
        ->assertForbidden();
})->with([
    'Employee',
    'Supervisor',
]);

it('denies HR Administrator access to Company settings via CompanyPolicy', function () {
    $hrAdmin = User::factory()->create();
    $hrAdmin->assignRole('HR Administrator');

    $company = Company::first();

    $this->actingAs($hrAdmin)
        ->get('/admin')
        ->assertOk();

    $this->actingAs($hrAdmin)
        ->get(CompanyResource::getUrl('index'))
        ->assertForbidden();

    $this->actingAs($hrAdmin)
        ->get(CompanyResource::getUrl('edit', ['record' => $company]))
        ->assertForbidden();
});

it('does not grant view_employee_salary to System Administrator or Supervisor by default', function () {
    $sysAdmin = User::factory()->create();
    $sysAdmin->assignRole('System Administrator');

    $supervisor = User::factory()->create();
    $supervisor->assignRole('Supervisor');

    $companyAdmin = User::factory()->create();
    $companyAdmin->assignRole('Company Administrator');

    $hrAdmin = User::factory()->create();
    $hrAdmin->assignRole('HR Administrator');

    expect($sysAdmin->can('view_employee_salary'))->toBeFalse();
    expect($supervisor->can('view_employee_salary'))->toBeFalse();
    expect($companyAdmin->can('view_employee_salary'))->toBeTrue();
    expect($hrAdmin->can('view_employee_salary'))->toBeTrue();
});
