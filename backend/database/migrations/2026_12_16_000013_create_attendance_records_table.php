<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained('employees');
            $table->foreignUuid('employee_schedule_id')->nullable()->constrained('employee_schedules');
            $table->date('work_date');
            $table->foreignUuid('clock_in_event_id')->nullable()->constrained('attendance_events');
            $table->foreignUuid('clock_out_event_id')->nullable()->constrained('attendance_events');
            $table->timestamp('actual_clock_in_at')->nullable();
            $table->timestamp('actual_clock_out_at')->nullable();
            $table->integer('late_minutes')->default(0);
            $table->integer('early_departure_minutes')->default(0);
            $table->integer('worked_minutes')->default(0);
            $table->string('attendance_status');
            $table->integer('calculation_version')->default(1);
            $table->timestamp('last_calculated_at');
            $table->timestamps();

            $table->unique(['employee_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
