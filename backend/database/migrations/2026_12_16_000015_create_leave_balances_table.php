<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignUuid('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->decimal('entitlement_days', 5, 2);
            $table->decimal('used_days', 5, 2)->default(0);
            $table->decimal('available_days', 5, 2);
            $table->integer('effective_year');
            $table->timestamps();

            $table->unique(['employee_id', 'leave_type_id', 'effective_year']);
        });

        DB::statement('ALTER TABLE leave_balances ADD CONSTRAINT chk_leave_balances_entitlement CHECK (entitlement_days >= 0)');
        DB::statement('ALTER TABLE leave_balances ADD CONSTRAINT chk_leave_balances_used CHECK (used_days >= 0)');
        DB::statement('ALTER TABLE leave_balances ADD CONSTRAINT chk_leave_balances_available CHECK (available_days >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
