<?php

namespace App\Services;

use App\Models\GeofenceSetting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Throwable;

class FaceLivenessService
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
        private readonly FonnteService $fonnte,
    ) {}

    /**
     * Evaluate PJ face liveness + optional face embedding match.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     passed: bool,
     *     locked: bool,
     *     liveness_score: float,
     *     face_match_score: ?float,
     *     threshold: float,
     *     message: string
     * }
     */
    public function verifyPj(User $pj, array $payload): array
    {
        $setting = GeofenceSetting::current();
        $threshold = (float) $setting->liveness_threshold;
        $maxFailures = max(1, (int) $setting->max_liveness_failures);
        $lockMinutes = max(1, (int) $setting->liveness_lock_minutes);

        if ($pj->isLivenessLocked()) {
            $remaining = max(1, (int) ceil(now()->diffInSeconds($pj->liveness_locked_until) / 60));

            return [
                'passed' => false,
                'locked' => true,
                'liveness_score' => 0.0,
                'face_match_score' => null,
                'threshold' => $threshold,
                'message' => "Sesi verifikasi wajah Anda dikunci sementara karena gagal {$maxFailures}x berturut-turut. Coba lagi dalam {$remaining} menit atau hubungi Admin SPPG.",
            ];
        }

        $score = $this->computeLivenessScore($payload);
        $faceMatchScore = $this->computeFaceMatchScore($pj, $payload['face_embedding'] ?? null);

        $passed = $score >= $threshold;
        if ($faceMatchScore !== null && $faceMatchScore < 0.70) {
            $passed = false;
        }

        if ($passed) {
            $pj->forceFill([
                'failed_liveness_attempts' => 0,
                'liveness_locked_until' => null,
            ])->save();

            $this->auditLogger->log(
                eventType: 'liveness_success',
                description: "Verifikasi wajah PJ {$pj->name} berhasil (skor liveness: ".number_format($score, 2).").",
                user: $pj,
                divisionId: $pj->division_id,
                severity: 'info',
                metadata: [
                    'liveness_score' => $score,
                    'face_match_score' => $faceMatchScore,
                    'threshold' => $threshold,
                ],
            );

            return [
                'passed' => true,
                'locked' => false,
                'liveness_score' => $score,
                'face_match_score' => $faceMatchScore,
                'threshold' => $threshold,
                'message' => 'Verifikasi wajah & liveness berhasil.',
            ];
        }

        $failures = (int) $pj->failed_liveness_attempts + 1;
        $locked = $failures >= $maxFailures;

        $pj->forceFill([
            'failed_liveness_attempts' => $failures,
            'liveness_locked_until' => $locked ? now()->addMinutes($lockMinutes) : null,
        ])->save();

        $this->auditLogger->log(
            eventType: $locked ? 'liveness_locked' : 'liveness_failed',
            description: $locked
                ? "PJ {$pj->name} terkunci {$lockMinutes} menit setelah {$failures}x gagal liveness (skor terakhir: ".number_format($score, 2).")."
                : "Verifikasi wajah PJ {$pj->name} gagal percobaan ke-{$failures} (skor: ".number_format($score, 2)." < {$threshold}).",
            user: $pj,
            divisionId: $pj->division_id,
            severity: $locked ? 'critical' : 'warning',
            metadata: [
                'liveness_score' => $score,
                'face_match_score' => $faceMatchScore,
                'threshold' => $threshold,
                'failures' => $failures,
                'locked' => $locked,
            ],
        );

        if ($locked) {
            $this->fonnte->alertLivenessLocked($pj, $score, $failures, $lockMinutes);
        }

        $message = $locked
            ? "Skor liveness (".number_format($score, 2).") di bawah {$threshold} sebanyak {$failures}x berturut-turut. Sesi Anda dikunci {$lockMinutes} menit & peringatan dikirim ke Admin SPPG."
            : "Skor liveness (".number_format($score, 2).") belum memenuhi batas minimal ".number_format($threshold, 2).". Sisa percobaan: ".($maxFailures - $failures)."x.";

        return [
            'passed' => false,
            'locked' => $locked,
            'liveness_score' => $score,
            'face_match_score' => $faceMatchScore,
            'threshold' => $threshold,
            'message' => $message,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function computeLivenessScore(array $payload): float
    {
        $driver = (string) config('sppg.liveness.driver', 'hybrid');
        $apiUrl = (string) config('sppg.liveness.api_url', '');

        if ($driver === 'external_api' && $apiUrl !== '' && ! empty($payload['selfie_image'])) {
            try {
                $response = Http::timeout(10)
                    ->withToken((string) config('sppg.liveness.api_key', ''))
                    ->post($apiUrl, [
                        'image' => $payload['selfie_image'],
                        'challenge' => $payload['challenge_metrics'] ?? [],
                    ]);

                if ($response->successful() && isset($response['liveness_score'])) {
                    return round(max(0.0, min(1.0, (float) $response['liveness_score'])), 4);
                }
            } catch (Throwable) {
                // Fall back to strict hybrid score calculation below
            }
        }

        $clientScore = isset($payload['liveness_score']) ? (float) $payload['liveness_score'] : 0.0;
        $hasValidImage = $this->isValidBase64Image((string) ($payload['selfie_image'] ?? ''));

        if (! $hasValidImage) {
            return 0.0;
        }

        // Verify challenge metrics if provided (blink/head-movement/motion variance)
        $metrics = $payload['challenge_metrics'] ?? null;
        if (is_array($metrics)) {
            $motion = (float) ($metrics['motion_score'] ?? 0);
            $brightness = (float) ($metrics['brightness_score'] ?? 0);
            $challengePassed = (bool) ($metrics['challenge_passed'] ?? false);

            if ($challengePassed && $motion > 0 && $brightness > 0) {
                $serverComposite = min(0.99, ($clientScore * 0.65) + ($motion * 0.20) + ($brightness * 0.15));

                return round(max(0.0, $serverComposite), 4);
            }
        }

        return round(max(0.0, min(1.0, $clientScore)), 4);
    }

    /**
     * Cosine similarity between stored PJ face embedding and live descriptor if enrolled.
     *
     * @param  array<int, float>|string|null  $candidateRaw
     */
    private function computeFaceMatchScore(User $pj, array|string|null $candidateRaw): ?float
    {
        $stored = $pj->decodedFaceEmbedding();
        if ($stored === null || count($stored) === 0 || $candidateRaw === null) {
            return null;
        }

        $candidate = is_string($candidateRaw) ? json_decode($candidateRaw, true) : $candidateRaw;
        if (! is_array($candidate) || count($candidate) !== count($stored)) {
            return null;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($stored as $i => $a) {
            $b = (float) $candidate[$i];
            $dot += $a * $b;
            $normA += $a * $a;
            $normB += $b * $b;
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }

        $cosine = $dot / (sqrt($normA) * sqrt($normB));

        return round(max(0.0, min(1.0, ($cosine + 1) / 2)), 4);
    }

    private function isValidBase64Image(string $dataUri): bool
    {
        if ($dataUri === '') {
            return false;
        }

        if (str_contains($dataUri, ',')) {
            [, $dataUri] = explode(',', $dataUri, 2);
        }

        $binary = base64_decode($dataUri, true);
        if ($binary === false || strlen($binary) < 100) {
            return false;
        }

        $img = @imagecreatefromstring($binary);
        if ($img === false) {
            return false;
        }
        imagedestroy($img);

        return true;
    }
}
