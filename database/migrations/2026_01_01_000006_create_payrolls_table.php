<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('title');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('draft')->index(); // draft | approved | paid
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->unsignedInteger('total_members')->default(0);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['start_date', 'end_date', 'status']);
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('division_id')->constrained('divisions')->restrictOnDelete();
            $table->unsignedInteger('hadir_days')->default(0);
            $table->unsignedInteger('terlambat_days')->default(0);
            $table->unsignedInteger('izin_days')->default(0);
            $table->unsignedInteger('sakit_days')->default(0);
            $table->unsignedInteger('alpha_days')->default(0);
            $table->unsignedInteger('total_late_minutes')->default(0);
            $table->decimal('base_rate_used', 12, 2)->default(0);
            $table->decimal('gross_pay', 14, 2)->default(0);
            $table->decimal('attendance_bonus', 12, 2)->default(0);
            $table->decimal('late_deduction', 12, 2)->default(0);
            $table->decimal('net_pay', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(['payroll_period_id', 'member_id', 'division_id'], 'payroll_items_period_member_div_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_periods');
    }
};
