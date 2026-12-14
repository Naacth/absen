<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLoggerService
{
    /**
     * Record a security or operational audit event.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $eventType,
        string $description,
        ?User $user = null,
        ?int $divisionId = null,
        string $severity = 'info',
        array $metadata = [],
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? request();

        return AuditLog::query()->create([
            'user_id' => $user?->id,
            'division_id' => $divisionId ?? $user?->division_id,
            'event_type' => $eventType,
            'severity' => $severity,
            'description' => $description,
            'metadata_json' => $metadata ?: null,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
