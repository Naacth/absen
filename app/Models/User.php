<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PJ = 'pj_divisi';

    protected $fillable = [
        'name',
        'nik',
        'email',
        'phone',
        'password',
        'role',
        'division_id',
        'is_backup_pj',
        'is_backup_active',
        'is_active',
        'face_embedding',
        'face_photo_path',
        'failed_liveness_attempts',
        'liveness_locked_until',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'face_embedding',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_backup_pj' => 'boolean',
            'is_backup_active' => 'boolean',
            'is_active' => 'boolean',
            'liveness_locked_until' => 'datetime',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function verificationSessions(): HasMany
    {
        return $this->hasMany(PjVerificationSession::class, 'pj_user_id');
    }

    public function recordedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'recorded_by_pj_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPj(): bool
    {
        return $this->role === self::ROLE_PJ;
    }

    public function canActAsPjNow(): bool
    {
        if (! $this->is_active || ! $this->isPj() || ! $this->division_id) {
            return false;
        }

        if ($this->is_backup_pj && ! $this->is_backup_active) {
            return false;
        }

        return true;
    }

    public function isLivenessLocked(): bool
    {
        return $this->liveness_locked_until !== null && $this->liveness_locked_until->isFuture();
    }

    /**
     * @return array<int, float>|null
     */
    public function decodedFaceEmbedding(): ?array
    {
        if (empty($this->face_embedding)) {
            return null;
        }

        $decoded = json_decode($this->face_embedding, true);

        return is_array($decoded) ? array_map('floatval', $decoded) : null;
    }
}
