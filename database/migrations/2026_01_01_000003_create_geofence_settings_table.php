<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geofence_settings', function (Blueprint $table) {
            $table->id();
            $table->string('location_name')->default('SPPG Curug Cukanggalih 2');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meters')->default(100);
            $table->unsignedInteger('max_gps_accuracy_meters')->default(150);
            $table->decimal('liveness_threshold', 4, 2)->default(0.85);
            $table->unsignedSmallInteger('session_duration_minutes')->default(30);
            $table->unsignedTinyInteger('max_liveness_failures')->default(3);
            $table->unsignedSmallInteger('liveness_lock_minutes')->default(15);
            $table->text('admin_whatsapp_targets')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geofence_settings');
    }
};
