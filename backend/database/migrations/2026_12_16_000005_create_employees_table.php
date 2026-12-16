<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('employee_number')->unique();
            $table->foreignUuid('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone');
            $table->text('address')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->foreignUuid('department_id')->constrained('departments');
            $table->foreignUuid('position_id')->constrained('positions');
            $table->uuid('supervisor_employee_id')->nullable()->index();
            $table->foreignUuid('primary_work_location_id')->constrained('work_locations');
            $table->string('employment_status')->default('ACTIVE')->index();
            $table->date('hire_date');
            $table->date('termination_date')->nullable();
            $table->timestamps();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreign('supervisor_employee_id')
                ->references('id')
                ->on('employees')
                ->nullOnDelete();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('supervisor_employee_id')
                ->references('id')
                ->on('employees')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['supervisor_employee_id']);
        });

        Schema::dropIfExists('employees');
    }
};
