<?php

namespace App\Services;

use App\Models\GeofenceSetting;

class GeofencingService
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Calculate Haversine distance in meters between two WGS84 coordinates.
     */
    public function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLon / 2) ** 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));

        return round(self::EARTH_RADIUS_METERS * $c, 2);
    }

    /**
     * Validate device GPS coordinates and accuracy against active SPPG geofence settings.
     *
     * @return array{
     *     valid: bool,
     *     reason: ?string,
     *     distance_meters: float,
     *     radius_meters: int,
     *     accuracy_meters: ?float,
     *     max_accuracy_meters: int,
     *     setting: GeofenceSetting
     * }
     */
    public function validate(float $latitude, float $longitude, ?float $accuracyMeters = null): array
    {
        $setting = GeofenceSetting::current();
        $distance = $this->calculateDistanceMeters(
            $latitude,
            $longitude,
            (float) $setting->latitude,
            (float) $setting->longitude
        );

        $maxAccuracy = (int) $setting->max_gps_accuracy_meters;
        if ($accuracyMeters !== null && $accuracyMeters > $maxAccuracy) {
            return [
                'valid' => false,
                'reason' => "Akurasi GPS terlalu rendah (".round($accuracyMeters, 1)." m, maksimal {$maxAccuracy} m). Pastikan GPS presisi tinggi aktif.",
                'distance_meters' => $distance,
                'radius_meters' => (int) $setting->radius_meters,
                'accuracy_meters' => $accuracyMeters,
                'max_accuracy_meters' => $maxAccuracy,
                'setting' => $setting,
            ];
        }

        if ($distance > (float) $setting->radius_meters) {
            return [
                'valid' => false,
                'reason' => "Lokasi Anda berada ".number_format($distance, 1)." meter dari {$setting->location_name} (maksimal radius {$setting->radius_meters} meter).",
                'distance_meters' => $distance,
                'radius_meters' => (int) $setting->radius_meters,
                'accuracy_meters' => $accuracyMeters,
                'max_accuracy_meters' => $maxAccuracy,
                'setting' => $setting,
            ];
        }

        return [
            'valid' => true,
            'reason' => null,
            'distance_meters' => $distance,
            'radius_meters' => (int) $setting->radius_meters,
            'accuracy_meters' => $accuracyMeters,
            'max_accuracy_meters' => $maxAccuracy,
            'setting' => $setting,
        ];
    }
}
