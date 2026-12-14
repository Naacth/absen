<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pj_verification_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pj_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('division_id')->constrained('divisions')->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->date('session_date');
            $table->decimal('liveness_score', 5, 4);
            $table->decimal('face_match_score', 5, 4)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('gps_accuracy_meters', 8, 2)->nullable();
            $table->decimal('distance_meters', 8, 2);
            $table->string('status', 20)->default('valid')->index(); // valid | expired | revoked
            $table->timestamp('verified_at');
            $table->timestamp('expires_at');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['pj_user_id', 'division_id', 'shift_id', 'expires_at'], 'pj_sessions_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pj_verification_sessions');
    }
};
