<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions')->restrictOnDelete();
            $table->string('nik', 32)->unique();
            $table->string('full_name');
            $table->string('phone', 30)->nullable();
            $table->string('position', 100)->nullable();
            $table->decimal('custom_rate', 12, 2)->nullable();
            $table->longText('face_embedding')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status', 20)->default('active')->index(); // active | inactive
            $table->date('joined_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['division_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
