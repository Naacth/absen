<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Division extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'daily_rate',
        'full_attendance_bonus',
        'late_penalty_amount',
        'late_penalty_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate' => 'decimal:2',
            'full_attendance_bonus' => 'decimal:2',
            'late_penalty_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function pjUsers(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_PJ);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->hasMany(Member::class)->where('status', Member::STATUS_ACTIVE);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function verificationSessions(): HasMany
    {
        return $this->hasMany(PjVerificationSession::class);
    }
}
