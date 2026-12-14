<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_period_id',
        'member_id',
        'division_id',
        'hadir_days',
        'terlambat_days',
        'izin_days',
        'sakit_days',
        'alpha_days',
        'total_late_minutes',
        'base_rate_used',
        'gross_pay',
        'attendance_bonus',
        'late_deduction',
        'net_pay',
    ];

    protected function casts(): array
    {
        return [
            'base_rate_used' => 'decimal:2',
            'gross_pay' => 'decimal:2',
            'attendance_bonus' => 'decimal:2',
            'late_deduction' => 'decimal:2',
            'net_pay' => 'decimal:2',
        ];
    }

    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }
}
