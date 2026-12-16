<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('overtime_request_id')->unique()->constrained('overtime_requests')->cascadeOnDelete();
            $table->timestamp('actual_start_at')->nullable();
            $table->timestamp('actual_end_at')->nullable();
            $table->foreignUuid('start_device_id')->nullable()->constrained('employee_devices');
            $table->foreignUuid('end_device_id')->nullable()->constrained('employee_devices');
            $table->jsonb('start_evidence_metadata')->nullable();
            $table->jsonb('end_evidence_metadata')->nullable();
            $table->integer('actual_minutes')->default(0);
            $table->integer('verified_minutes')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->string('status')->default('NOT_STARTED')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_records');
    }
};
