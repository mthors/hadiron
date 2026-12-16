<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignUuid('leave_type_id')->constrained('leave_types');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('requested_days', 5, 2);
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->string('status')->default('PENDING')->index();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        DB::statement('ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_requests_dates CHECK (end_date >= start_date)');
        DB::statement('ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_requests_days CHECK (requested_days > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
