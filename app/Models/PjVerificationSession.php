<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PjVerificationSession extends Model
{
    use HasFactory;

    public const STATUS_VALID = 'valid';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'pj_user_id',
        'division_id',
        'shift_id',
        'session_date',
        'liveness_score',
        'face_match_score',
        'latitude',
        'longitude',
        'gps_accuracy_meters',
        'distance_meters',
        'status',
        'verified_at',
        'expires_at',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'liveness_score' => 'float',
            'face_match_score' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'gps_accuracy_meters' => 'float',
            'distance_meters' => 'float',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function pjUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pj_user_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'pj_session_id');
    }

    public function isCurrentlyValid(): bool
    {
        return $this->status === self::STATUS_VALID
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }
}
