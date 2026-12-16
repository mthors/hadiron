<?php

namespace Database\Seeders;

use App\Domain\Organization\Models\Company;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            LeaveTypesSeeder::class,
        ]);

        Company::firstOrCreate(
            ['name' => 'Hadiron Default Company'],
            [
                'legal_name' => 'PT Hadiron Teknologi Indonesia',
                'timezone' => 'Asia/Jakarta',
                'locale' => 'id-ID',
                'currency' => 'IDR',
            ]
        );
    }
}
