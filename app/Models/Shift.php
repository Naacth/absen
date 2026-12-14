<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'start_time',
        'end_time',
        'late_tolerance_minutes',
        'attendance_deadline_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'late_tolerance_minutes' => 'integer',
            'attendance_deadline_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function verificationSessions(): HasMany
    {
        return $this->hasMany(PjVerificationSession::class);
    }

    public function startCarbonForDate(Carbon $date): Carbon
    {
        return Carbon::parse($date->toDateString().' '.$this->start_time, config('app.timezone'));
    }

    public function endCarbonForDate(Carbon $date): Carbon
    {
        $start = $this->startCarbonForDate($date);
        $end = Carbon::parse($date->toDateString().' '.$this->end_time, config('app.timezone'));
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return $end;
    }
}
