<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE UNIQUE INDEX employee_devices_one_active_per_employee_idx ON employee_devices (employee_id) WHERE status = 'ACTIVE'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS employee_devices_one_active_per_employee_idx');
    }
};
