<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_actions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('request_type');
            $table->uuid('request_id');
            $table->foreignUuid('approver_user_id')->constrained('users');
            $table->string('action');
            $table->text('comments')->nullable();
            $table->timestamp('acted_at');

            $table->index(['request_type', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_actions');
    }
};
