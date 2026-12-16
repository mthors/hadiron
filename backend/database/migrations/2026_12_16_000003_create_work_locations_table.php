<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->integer('geofence_radius_meters')->default(100);
            $table->integer('maximum_gps_accuracy_meters')->default(30);
            $table->boolean('allow_low_accuracy_flag')->default(false);
            $table->integer('flagged_accuracy_ceiling_meters')->default(80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE work_locations ADD CONSTRAINT chk_work_locations_latitude CHECK (latitude >= -90 AND latitude <= 90)');
        DB::statement('ALTER TABLE work_locations ADD CONSTRAINT chk_work_locations_longitude CHECK (longitude >= -180 AND longitude <= 180)');
        DB::statement('ALTER TABLE work_locations ADD CONSTRAINT chk_work_locations_geofence_radius CHECK (geofence_radius_meters > 0)');
        DB::statement('ALTER TABLE work_locations ADD CONSTRAINT chk_work_locations_max_accuracy CHECK (maximum_gps_accuracy_meters > 0)');
        DB::statement('ALTER TABLE work_locations ADD CONSTRAINT chk_work_locations_flagged_ceiling CHECK (flagged_accuracy_ceiling_meters > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('work_locations');
    }
};
