<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('division_id')->constrained('divisions')->restrictOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('recorded_by_pj_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('pj_session_id')->nullable()->constrained('pj_verification_sessions')->nullOnDelete();
            $table->date('attendance_date');
            $table->string('status', 20)->index(); // hadir | terlambat | izin | sakit | alpha
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->string('photo_watermark_path')->nullable();
            $table->string('checkout_photo_watermark_path')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('gps_accuracy_meters', 8, 2)->nullable();
            $table->decimal('distance_meters', 8, 2)->nullable();
            $table->boolean('is_admin_override')->default(false);
            $table->boolean('is_validated')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['member_id', 'shift_id', 'attendance_date'], 'attendances_member_shift_date_unique');
            $table->index(['division_id', 'attendance_date', 'status'], 'attendances_div_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
