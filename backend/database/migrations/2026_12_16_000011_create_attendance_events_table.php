<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained('employees');
            $table->foreignUuid('employee_schedule_id')->nullable()->constrained('employee_schedules');
            $table->foreignUuid('work_location_id')->constrained('work_locations');
            $table->foreignUuid('device_id')->nullable()->constrained('employee_devices');
            $table->string('event_type');
            $table->string('source')->default('MOBILE');
            $table->timestamp('server_recorded_at');
            $table->timestamp('client_captured_at')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('gps_accuracy_meters', 8, 2)->nullable();
            $table->decimal('calculated_distance_meters', 10, 2)->nullable();
            $table->string('idempotency_key');
            $table->string('validation_status');
            $table->string('rejection_reason')->nullable();
            $table->jsonb('device_metadata')->nullable();
            $table->foreignUuid('recorded_by_user_id')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamp('created_at');

            $table->unique(['employee_id', 'idempotency_key']);
            $table->index(['employee_id', 'server_recorded_at']);
            $table->index(['employee_schedule_id', 'event_type']);
            $table->index(['validation_status', 'server_recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_events');
    }
};
