<?php

namespace App\Services;

use App\Models\Division;
use App\Models\GeofenceSetting;
use App\Models\Shift;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Http;
use Throwable;

class FonnteService
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Send a WhatsApp message to one or more target numbers via Fonnte API.
     *
     * @param  array<int, string>|string|null  $targets
     */
    public function sendAlert(string $eventType, string $message, array|string|null $targets = null): void
    {
        $numbers = $this->resolveTargets($targets);

        foreach ($numbers as $phone) {
            $this->sendSingle($phone, $eventType, $message);
        }
    }

    public function alertGeofenceViolation(User $pj, float $distanceMeters, int $radiusMeters, float $lat, float $lng): void
    {
        $divName = $pj->division?->name ?? 'Tanpa Divisi';
        $time = now()->format('d/m/Y H:i:s').' WIB';

        $message = "[PERINGATAN GEOFENCE - SPPG Curug Cukanggalih 2]\n"
            ."PJ: {$pj->name} ({$divName})\n"
            ."Jarak terdeteksi: ".number_format($distanceMeters, 1)." m (Batas: {$radiusMeters} m)\n"
            ."Koordinat: {$lat}, {$lng}\n"
            ."Waktu: {$time}\n"
            ."Status: Akses absensi DIBLOKIR otomatis.";

        $this->sendAlert('geofence_violation', $message);
    }

    public function alertLivenessLocked(User $pj, float $lastScore, int $failures, int $lockMinutes): void
    {
        $divName = $pj->division?->name ?? 'Tanpa Divisi';
        $time = now()->format('d/m/Y H:i:s').' WIB';

        $message = "[PERINGATAN VERMUK / LIVENESS - SPPG Curug Cukanggalih 2]\n"
            ."PJ: {$pj->name} ({$divName})\n"
            ."Kegagalan berturut-turut: {$failures}x (Skor terakhir: ".number_format($lastScore, 2).")\n"
            ."Waktu: {$time}\n"
            ."Status: Sesi absensi PJ DIKUNCI sementara selama {$lockMinutes} menit.";

        $this->sendAlert('liveness_locked', $message);
    }

    public function alertDivisionMissedDeadline(Division $division, Shift $shift, int $recordedCount, int $totalActive): void
    {
        $time = now()->format('d/m/Y H:i:s').' WIB';

        $message = "[PENGINGAT ABSENSI DIVISI - SPPG Curug Cukanggalih 2]\n"
            ."Divisi: {$division->name} ({$division->code})\n"
            ."Shift: {$shift->name}\n"
            ."Progress: {$recordedCount}/{$totalActive} anggota tercatat melewati batas toleransi.\n"
            ."Waktu: {$time}";

        $this->sendAlert('division_missed_deadline', $message);
    }

    private function sendSingle(string $phone, string $eventType, string $message): void
    {
        $enabled = (bool) config('sppg.fonnte.enabled');
        $token = (string) config('sppg.fonnte.token');

        if (! $enabled || $token === '') {
            WhatsappLog::query()->create([
                'recipient_phone' => $phone,
                'event_type' => $eventType,
                'message' => $message,
                'status' => 'dry_run',
                'response_json' => ['reason' => 'Fonnte disabled or token empty; logged for audit.'],
            ]);

            return;
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post((string) config('sppg.fonnte.endpoint', 'https://api.fonnte.com/send'), [
                    'target' => $phone,
                    'message' => $message,
                    'countryCode' => (string) config('sppg.fonnte.country_code', '62'),
                ]);

            $json = $response->json();
            $ok = $response->successful() && (($json['status'] ?? true) !== false);

            WhatsappLog::query()->create([
                'recipient_phone' => $phone,
                'event_type' => $eventType,
                'message' => $message,
                'status' => $ok ? 'sent' : 'failed',
                'response_json' => is_array($json) ? $json : ['raw' => $response->body()],
            ]);

            $this->auditLogger->log(
                eventType: 'whatsapp_alert_sent',
                description: "Notifikasi WhatsApp ({$eventType}) ke {$phone}: ".($ok ? 'terkirim' : 'gagal'),
                severity: $ok ? 'info' : 'warning',
                metadata: ['phone' => $phone, 'event_type' => $eventType, 'status' => $ok ? 'sent' : 'failed'],
            );
        } catch (Throwable $e) {
            WhatsappLog::query()->create([
                'recipient_phone' => $phone,
                'event_type' => $eventType,
                'message' => $message,
                'status' => 'failed',
                'response_json' => ['error' => $e->getMessage()],
            ]);
        }
    }

    /**
     * @param  array<int, string>|string|null  $targets
     * @return array<int, string>
     */
    private function resolveTargets(array|string|null $targets): array
    {
        if (is_array($targets) && count($targets) > 0) {
            return array_values(array_filter(array_map('trim', $targets)));
        }

        if (is_string($targets) && trim($targets) !== '') {
            return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $targets) ?: [])));
        }

        return GeofenceSetting::current()->parsedAdminWhatsappTargets();
    }
}
