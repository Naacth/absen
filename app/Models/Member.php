<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'division_id',
        'nik',
        'full_name',
        'phone',
        'position',
        'custom_rate',
        'face_embedding',
        'profile_photo_path',
        'status',
        'joined_at',
    ];

    protected $hidden = [
        'face_embedding',
    ];

    protected function casts(): array
    {
        return [
            'custom_rate' => 'decimal:2',
            'joined_at' => 'date',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function scopeForDivision(Builder $query, ?int $divisionId): Builder
    {
        return $divisionId ? $query->where('division_id', $divisionId) : $query;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function effectiveDailyRate(): float
    {
        if ($this->custom_rate !== null) {
            return (float) $this->custom_rate;
        }

        return (float) ($this->division?->daily_rate ?? 0);
    }
}
