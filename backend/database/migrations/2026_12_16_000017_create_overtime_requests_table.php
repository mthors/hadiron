<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignUuid('employee_schedule_id')->nullable()->constrained('employee_schedules')->nullOnDelete();
            $table->timestamp('requested_start_at');
            $table->timestamp('requested_end_at');
            $table->integer('requested_minutes');
            $table->text('reason');
            $table->string('status')->default('PENDING')->index();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        DB::statement('ALTER TABLE overtime_requests ADD CONSTRAINT chk_overtime_requests_times CHECK (requested_end_at > requested_start_at)');
        DB::statement('ALTER TABLE overtime_requests ADD CONSTRAINT chk_overtime_requests_minutes CHECK (requested_minutes > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
    }
};
