<?php

namespace Database\Seeders;

use App\Domain\Leave\Models\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'code' => 'ANNUAL',
                'name' => 'Annual Leave',
                'annual_entitlement' => 12.00,
                'requires_documentation' => false,
                'is_paid' => true,
                'is_active' => true,
            ],
            [
                'code' => 'SICK',
                'name' => 'Sick Leave',
                'annual_entitlement' => null,
                'requires_documentation' => true,
                'is_paid' => true,
                'is_active' => true,
            ],
            [
                'code' => 'UNPAID',
                'name' => 'Unpaid Leave',
                'annual_entitlement' => null,
                'requires_documentation' => false,
                'is_paid' => false,
                'is_active' => true,
            ],
            [
                'code' => 'MATERNITY',
                'name' => 'Maternity Leave',
                'annual_entitlement' => 90.00,
                'requires_documentation' => true,
                'is_paid' => true,
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            LeaveType::firstOrCreate(
                ['code' => $type['code']],
                $type,
            );
        }
    }
}
