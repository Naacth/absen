<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 32)->unique();
            $table->text('description')->nullable();
            $table->decimal('daily_rate', 12, 2)->default(0);
            $table->decimal('full_attendance_bonus', 12, 2)->default(0);
            $table->decimal('late_penalty_amount', 12, 2)->default(0);
            $table->string('late_penalty_type', 20)->default('flat'); // flat | per_minute
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('divisions');
    }
};
