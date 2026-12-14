<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    public const STATUS_HADIR = 'hadir';
    public const STATUS_TERLAMBAT = 'terlambat';
    public const STATUS_IZIN = 'izin';
    public const STATUS_SAKIT = 'sakit';
    public const STATUS_ALPHA = 'alpha';

    public const PAYABLE_STATUSES = [
        self::STATUS_HADIR,
        self::STATUS_TERLAMBAT,
    ];

    public const PHOTO_REQUIRED_STATUSES = [
        self::STATUS_HADIR,
        self::STATUS_TERLAMBAT,
    ];

    protected $fillable = [
        'member_id',
        'division_id',
        'shift_id',
        'recorded_by_pj_id',
        'pj_session_id',
        'attendance_date',
        'status',
        'check_in_at',
        'check_out_at',
        'late_minutes',
        'photo_watermark_path',
        'checkout_photo_watermark_path',
        'latitude',
        'longitude',
        'gps_accuracy_meters',
        'distance_meters',
        'is_admin_override',
        'is_validated',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'late_minutes' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'gps_accuracy_meters' => 'float',
            'distance_meters' => 'float',
            'is_admin_override' => 'boolean',
            'is_validated' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function recordedByPj(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_pj_id');
    }

    public function pjSession(): BelongsTo
    {
        return $this->belongsTo(PjVerificationSession::class, 'pj_session_id');
    }

    public function scopeForDivision(Builder $query, ?int $divisionId): Builder
    {
        return $divisionId ? $query->where('division_id', $divisionId) : $query;
    }

    public function scopeValidatedPayable(Builder $query): Builder
    {
        return $query->where('is_validated', true)
            ->whereIn('status', self::PAYABLE_STATUSES);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_HADIR => 'Hadir',
            self::STATUS_TERLAMBAT => 'Terlambat',
            self::STATUS_IZIN => 'Izin',
            self::STATUS_SAKIT => 'Sakit',
            self::STATUS_ALPHA => 'Alpha',
        ];
    }
}
