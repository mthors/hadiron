<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_evidence', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('attendance_event_id')->unique()->constrained('attendance_events');
            $table->string('storage_path');
            $table->string('mime_type');
            $table->integer('file_size');
            $table->string('checksum', 64)->index();
            $table->timestamp('captured_at');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_evidence');
    }
};
