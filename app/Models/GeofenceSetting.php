<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeofenceSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'location_name',
        'latitude',
        'longitude',
        'radius_meters',
        'max_gps_accuracy_meters',
        'liveness_threshold',
        'session_duration_minutes',
        'max_liveness_failures',
        'liveness_lock_minutes',
        'admin_whatsapp_targets',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'max_gps_accuracy_meters' => 'integer',
            'liveness_threshold' => 'float',
            'session_duration_minutes' => 'integer',
            'max_liveness_failures' => 'integer',
            'liveness_lock_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::query()->where('is_active', true)->latest('id')->first()
            ?? new self([
                'location_name' => config('sppg.unit_name'),
                'latitude' => config('sppg.geofence.default_latitude'),
                'longitude' => config('sppg.geofence.default_longitude'),
                'radius_meters' => config('sppg.geofence.default_radius_meters'),
                'max_gps_accuracy_meters' => config('sppg.geofence.default_max_gps_accuracy'),
                'liveness_threshold' => config('sppg.liveness.min_score'),
                'session_duration_minutes' => config('sppg.liveness.session_duration_minutes'),
                'max_liveness_failures' => config('sppg.liveness.max_failures'),
                'liveness_lock_minutes' => config('sppg.liveness.lock_minutes'),
                'admin_whatsapp_targets' => config('sppg.fonnte.default_admin_targets'),
                'is_active' => true,
            ]);
    }

    /**
     * @return array<int, string>
     */
    public function parsedAdminWhatsappTargets(): array
    {
        $raw = (string) ($this->admin_whatsapp_targets ?: config('sppg.fonnte.default_admin_targets', ''));
        if ($raw === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw) ?: [])));
    }
}
