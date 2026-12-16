<?php

namespace Database\Seeders;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view_company_settings',
            'manage_company_settings',
            'view_users',
            'manage_users',
            'view_employees',
            'manage_employees',
            'view_employee_salary',
            'manage_employee_salary',
            'view_attendance',
            'manage_attendance',
            'view_leave',
            'manage_leave',
            'approve_leave',
            'view_overtime',
            'manage_overtime',
            'approve_overtime',
            'view_reports',
            'view_audit_logs',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $rolePermissions = [
            'System Administrator' => [
                'view_company_settings',
                'manage_company_settings',
                'view_users',
                'manage_users',
                'view_audit_logs',
            ],
            'Company Administrator' => $permissions,
            'HR Administrator' => [
                'view_company_settings',
                'view_users',
                'view_employees',
                'manage_employees',
                'view_employee_salary',
                'manage_employee_salary',
                'view_attendance',
                'manage_attendance',
                'view_leave',
                'manage_leave',
                'approve_leave',
                'view_overtime',
                'manage_overtime',
                'approve_overtime',
                'view_reports',
            ],
            'Supervisor' => [
                'view_employees',
                'view_attendance',
                'view_leave',
                'approve_leave',
                'view_overtime',
                'approve_overtime',
                'view_reports',
            ],
            'Employee' => [
                'view_attendance',
                'view_leave',
                'view_overtime',
            ],
        ];

        foreach ($rolePermissions as $roleName => $assignedPermissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($assignedPermissions);
        }
    }
}
