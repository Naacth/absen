<?php

return [
    'unit_name' => env('SPPG_UNIT_NAME', 'SPPG Curug Cukanggalih 2'),

    'geofence' => [
        // Titik pin Google Maps SPPG Curug (Drijaya Wahana Perkasa) - Curug Cukanggalih 2
        'default_latitude' => (float) env('SPPG_DEFAULT_LATITUDE', -6.2577369),
        'default_longitude' => (float) env('SPPG_DEFAULT_LONGITUDE', 106.5500299),
        'default_radius_meters' => (int) env('SPPG_DEFAULT_RADIUS_METERS', 100),
        'default_max_gps_accuracy' => (int) env('SPPG_MAX_GPS_ACCURACY', 150),
    ],

    'liveness' => [
        'driver' => env('FACE_LIVENESS_DRIVER', 'hybrid'), // hybrid | external_api
        'min_score' => (float) env('FACE_LIVENESS_MIN_SCORE', 0.85),
        'session_duration_minutes' => (int) env('PJ_SESSION_DURATION_MINUTES', 30),
        'max_failures' => (int) env('FACE_LIVENESS_MAX_FAILURES', 3),
        'lock_minutes' => (int) env('FACE_LIVENESS_LOCK_MINUTES', 15),
        'api_url' => env('FACE_LIVENESS_API_URL'),
        'api_key' => env('FACE_LIVENESS_API_KEY'),
        'member_face_match_enabled' => (bool) env('MEMBER_FACE_MATCH_ENABLED', false),
    ],

    'watermark' => [
        'max_width' => (int) env('WATERMARK_MAX_WIDTH', 1280),
        'jpeg_quality' => (int) env('WATERMARK_JPEG_QUALITY', 84),
        'storage_disk' => env('WATERMARK_STORAGE_DISK', 'local'),
        'storage_directory' => 'attendance-watermarks',
    ],

    'fonnte' => [
        'enabled' => (bool) env('FONNTE_ENABLED', false),
        'token' => env('FONNTE_TOKEN'),
        'endpoint' => env('FONNTE_ENDPOINT', 'https://api.fonnte.com/send'),
        'country_code' => env('FONNTE_COUNTRY_CODE', '62'),
        'default_admin_targets' => env('FONNTE_ADMIN_TARGETS', ''),
    ],
];
