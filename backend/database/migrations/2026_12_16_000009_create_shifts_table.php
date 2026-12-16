<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('break_duration_minutes')->default(60);
            $table->integer('grace_period_minutes')->default(0);
            $table->integer('required_work_minutes');
            $table->jsonb('applicable_weekdays');
            $table->boolean('is_overnight')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE shifts ADD CONSTRAINT chk_shifts_break_duration CHECK (break_duration_minutes >= 0)');
        DB::statement('ALTER TABLE shifts ADD CONSTRAINT chk_shifts_grace_period CHECK (grace_period_minutes >= 0)');
        DB::statement('ALTER TABLE shifts ADD CONSTRAINT chk_shifts_required_work CHECK (required_work_minutes > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
