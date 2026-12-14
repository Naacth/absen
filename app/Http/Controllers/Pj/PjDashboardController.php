<?php

namespace App\Http\Controllers\Pj;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\GeofenceSetting;
use App\Models\Member;
use App\Models\PjVerificationSession;
use App\Models\Shift;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Services\FaceLivenessService;
use App\Services\FonnteService;
use App\Services\GeofencingService;
use App\Services\WatermarkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PjDashboardController extends Controller
{
    public function __construct(
        private readonly GeofencingService $geofencing,
        private readonly FaceLivenessService $faceLiveness,
        private readonly WatermarkService $watermark,
        private readonly AuditLoggerService $auditLogger,
        private readonly FonnteService $fonnte,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $pj */
        $pj = $request->user();
        $pj->load('division');

        $shifts = Shift::query()->where('is_active', true)->orderBy('start_time')->get();
        $selectedShiftId = (int) $request->query('shift_id', $shifts->first()?->id ?? 0);
        $selectedShift = $shifts->firstWhere('id', $selectedShiftId) ?? $shifts->first();

        $today = now()->toDateString();
        $geofence = GeofenceSetting::current();

        $activeSession = null;
        if ($selectedShift) {
            $activeSession = PjVerificationSession::query()
                ->where('pj_user_id', $pj->id)
                ->where('division_id', $pj->division_id)
                ->where('shift_id', $selectedShift->id)
                ->whereDate('session_date', $today)
                ->where('status', PjVerificationSession::STATUS_VALID)
                ->where('expires_at', '>', now())
                ->latest('id')
                ->first();
        }

        $members = Member::query()
            ->where('division_id', $pj->division_id)
            ->active()
            ->orderBy('full_name')
            ->get();

        $attendances = collect();
        if ($selectedShift) {
            $attendances = Attendance::query()
                ->where('division_id', $pj->division_id)
                ->where('shift_id', $selectedShift->id)
                ->whereDate('attendance_date', $today)
                ->get()
                ->keyBy('member_id');
        }

        $recordedCount = $attendances->count();
        $totalMembers = $members->count();

        return view('pj.dashboard', compact(
            'pj',
            'shifts',
            'selectedShift',
            'geofence',
            'activeSession',
            'members',
            'attendances',
            'recordedCount',
            'totalMembers',
            'today',
        ));
    }

    public function verifyLocationAndLiveness(Request $request): JsonResponse
    {
        /** @var User $pj */
        $pj = $request->user();
        $pj->load('division');

        $validated = $request->validate([
            'shift_id' => ['required', 'integer', Rule::exists('shifts', 'id')->where('is_active', true)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps_accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'liveness_score' => ['required', 'numeric', 'min:0', 'max:1'],
            'selfie_image' => ['required', 'string'],
            'face_embedding' => ['nullable'],
            'challenge_metrics' => ['nullable', 'array'],
        ]);

        // Step 1: Server-side Geofencing validation (FR-02)
        $geoResult = $this->geofencing->validate(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            isset($validated['gps_accuracy_meters']) ? (float) $validated['gps_accuracy_meters'] : null
        );

        if (! $geoResult['valid']) {
            $this->auditLogger->log(
                eventType: 'geofence_violation',
                description: "Blokir geofence PJ {$pj->name}: {$geoResult['reason']}",
                user: $pj,
                divisionId: $pj->division_id,
                severity: 'warning',
                metadata: [
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'distance_meters' => $geoResult['distance_meters'],
                    'radius_meters' => $geoResult['radius_meters'],
                    'accuracy_meters' => $geoResult['accuracy_meters'],
                ],
                request: $request,
            );

            $this->fonnte->alertGeofenceViolation(
                $pj,
                $geoResult['distance_meters'],
                $geoResult['radius_meters'],
                (float) $validated['latitude'],
                (float) $validated['longitude']
            );

            return response()->json([
                'ok' => false,
                'stage' => 'geofence',
                'message' => $geoResult['reason'],
                'distance_meters' => $geoResult['distance_meters'],
                'radius_meters' => $geoResult['radius_meters'],
            ], 422);
        }

        // Step 2: Face Liveness Verification (FR-03)
        $livenessResult = $this->faceLiveness->verifyPj($pj, $validated);

        if (! $livenessResult['passed']) {
            return response()->json([
                'ok' => false,
                'stage' => 'liveness',
                'locked' => $livenessResult['locked'],
                'liveness_score' => $livenessResult['liveness_score'],
                'threshold' => $livenessResult['threshold'],
                'message' => $livenessResult['message'],
            ], $livenessResult['locked'] ? 423 : 422);
        }

        // Step 3: Create valid PJ verification session window (e.g. 30 minutes)
        $setting = $geoResult['setting'];
        $duration = max(5, (int) $setting->session_duration_minutes);
        $now = now();

        // Revoke older active sessions for same PJ + shift today
        PjVerificationSession::query()
            ->where('pj_user_id', $pj->id)
            ->where('shift_id', $validated['shift_id'])
            ->whereDate('session_date', $now->toDateString())
            ->where('status', PjVerificationSession::STATUS_VALID)
            ->update(['status' => PjVerificationSession::STATUS_REVOKED]);

        $session = PjVerificationSession::query()->create([
            'pj_user_id' => $pj->id,
            'division_id' => $pj->division_id,
            'shift_id' => (int) $validated['shift_id'],
            'session_date' => $now->toDateString(),
            'liveness_score' => $livenessResult['liveness_score'],
            'face_match_score' => $livenessResult['face_match_score'],
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'gps_accuracy_meters' => isset($validated['gps_accuracy_meters']) ? (float) $validated['gps_accuracy_meters'] : null,
            'distance_meters' => $geoResult['distance_meters'],
            'status' => PjVerificationSession::STATUS_VALID,
            'verified_at' => $now,
            'expires_at' => $now->copy()->addMinutes($duration),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Verifikasi lokasi ({$geoResult['distance_meters']} m) & wajah (skor ".number_format($livenessResult['liveness_score'], 2).") berhasil! Sesi absensi dibuka selama {$duration} menit.",
            'session' => [
                'id' => $session->id,
                'distance_meters' => $session->distance_meters,
                'liveness_score' => $session->liveness_score,
                'expires_at' => $session->expires_at->toIso8601String(),
                'expires_at_label' => $session->expires_at->format('H:i:s').' WIB',
            ],
        ]);
    }

    public function enrollFace(Request $request): JsonResponse
    {
        /** @var User $pj */
        $pj = $request->user();

        $validated = $request->validate([
            'face_embedding' => ['required', 'array', 'min:16'],
            'face_embedding.*' => ['numeric'],
        ]);

        $pj->forceFill([
            'face_embedding' => json_encode(array_map('floatval', $validated['face_embedding'])),
        ])->save();

        $this->auditLogger->log(
            eventType: 'pj_face_enrolled',
            description: "PJ {$pj->name} mendaftarkan profil vektor wajah biometrik.",
            user: $pj,
            divisionId: $pj->division_id,
            request: $request,
        );

        return response()->json([
            'ok' => true,
            'message' => 'Profil wajah PJ berhasil didaftarkan untuk verifikasi berikutnya.',
        ]);
    }

    public function recordMemberAttendance(Request $request): JsonResponse
    {
        /** @var User $pj */
        $pj = $request->user();
        $pj->load('division');

        $validated = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'status' => ['required', Rule::in([
                Attendance::STATUS_HADIR,
                Attendance::STATUS_TERLAMBAT,
                Attendance::STATUS_IZIN,
                Attendance::STATUS_SAKIT,
                Attendance::STATUS_ALPHA,
            ])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'gps_accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'photo' => ['nullable', 'image', 'max:8192'],
            'photo_base64' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var Member $member */
        $member = Member::query()->with('division')->findOrFail($validated['member_id']);
        Gate::authorize('viewMember', $member);

        if ($member->status !== Member::STATUS_ACTIVE) {
            return response()->json(['ok' => false, 'message' => 'Anggota sudah tidak aktif.'], 422);
        }

        $today = now();
        $dateStr = $today->toDateString();

        /** @var PjVerificationSession|null $session */
        $session = PjVerificationSession::query()
            ->where('pj_user_id', $pj->id)
            ->where('division_id', $pj->division_id)
            ->where('shift_id', $validated['shift_id'])
            ->whereDate('session_date', $dateStr)
            ->where('status', PjVerificationSession::STATUS_VALID)
            ->where('expires_at', '>', $today)
            ->latest('id')
            ->first();

        if (! $session) {
            return response()->json([
                'ok' => false,
                'message' => 'Sesi verifikasi geofence & wajah PJ belum aktif atau sudah kedaluwarsa. Lakukan verifikasi ulang terlebih dahulu.',
            ], 403);
        }

        // Re-validate GPS if provided on attendance submission
        $lat = isset($validated['latitude']) ? (float) $validated['latitude'] : (float) $session->latitude;
        $lng = isset($validated['longitude']) ? (float) $validated['longitude'] : (float) $session->longitude;
        $acc = isset($validated['gps_accuracy_meters']) ? (float) $validated['gps_accuracy_meters'] : $session->gps_accuracy_meters;

        $geoResult = $this->geofencing->validate($lat, $lng, $acc);
        if (! $geoResult['valid']) {
            $this->auditLogger->log(
                eventType: 'geofence_violation',
                description: "Pengiriman absensi {$member->full_name} ditolak: {$geoResult['reason']}",
                user: $pj,
                divisionId: $pj->division_id,
                severity: 'warning',
                request: $request,
            );

            $this->fonnte->alertGeofenceViolation($pj, $geoResult['distance_meters'], $geoResult['radius_meters'], $lat, $lng);

            return response()->json(['ok' => false, 'message' => $geoResult['reason']], 422);
        }

        /** @var Shift $shift */
        $shift = Shift::query()->findOrFail($validated['shift_id']);
        $status = $validated['status'];
        $lateMinutes = 0;

        if (in_array($status, [Attendance::STATUS_HADIR, Attendance::STATUS_TERLAMBAT], true)) {
            $shiftStart = $shift->startCarbonForDate($today);
            $toleranceCutoff = $shiftStart->copy()->addMinutes($shift->late_tolerance_minutes);

            if ($today->greaterThan($toleranceCutoff)) {
                $status = Attendance::STATUS_TERLAMBAT;
                $lateMinutes = max(1, (int) $shiftStart->diffInMinutes($today));
            } elseif ($status === Attendance::STATUS_TERLAMBAT) {
                $lateMinutes = max(1, (int) max(0, $shiftStart->diffInMinutes($today, false)));
            }
        }

        $photoSource = $request->file('photo') ?? ($validated['photo_base64'] ?? null);
        if (in_array($status, Attendance::PHOTO_REQUIRED_STATUSES, true) && empty($photoSource)) {
            return response()->json([
                'ok' => false,
                'message' => 'Status Hadir atau Terlambat wajib menyertakan foto bukti langsung dari kamera.',
            ], 422);
        }

        $photoPath = null;
        if (! empty($photoSource)) {
            $photoPath = $this->watermark->processAndStore($photoSource, [
                'member' => $member,
                'division' => $pj->division,
                'recorder' => $pj,
                'latitude' => $lat,
                'longitude' => $lng,
                'distance_meters' => $geoResult['distance_meters'],
                'captured_at' => $today,
                'type' => 'CHECK-IN',
                'is_admin_override' => false,
            ]);
        }

        $existing = Attendance::query()
            ->where('member_id', $member->id)
            ->where('shift_id', $shift->id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        $attendance = Attendance::query()->updateOrCreate(
            [
                'member_id' => $member->id,
                'shift_id' => $shift->id,
                'attendance_date' => $dateStr,
            ],
            [
                'division_id' => $pj->division_id,
                'recorded_by_pj_id' => $pj->id,
                'pj_session_id' => $session->id,
                'status' => $status,
                'check_in_at' => in_array($status, Attendance::PHOTO_REQUIRED_STATUSES, true) ? ($existing?->check_in_at ?? $today) : null,
                'late_minutes' => $lateMinutes,
                'photo_watermark_path' => $photoPath ?? $existing?->photo_watermark_path,
                'latitude' => $lat,
                'longitude' => $lng,
                'gps_accuracy_meters' => $acc,
                'distance_meters' => $geoResult['distance_meters'],
                'is_admin_override' => false,
                'is_validated' => true,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        $this->auditLogger->log(
            eventType: 'attendance_checkin',
            description: "PJ {$pj->name} mencatat absensi {$member->full_name} ({$status}).",
            user: $pj,
            divisionId: $pj->division_id,
            metadata: [
                'attendance_id' => $attendance->id,
                'member_id' => $member->id,
                'status' => $status,
                'late_minutes' => $lateMinutes,
                'distance_meters' => $geoResult['distance_meters'],
            ],
            request: $request,
        );

        return response()->json([
            'ok' => true,
            'message' => "Absensi {$member->full_name} tercatat sebagai ".strtoupper($status).'.',
            'attendance' => [
                'id' => $attendance->id,
                'member_id' => $attendance->member_id,
                'status' => $attendance->status,
                'status_label' => Attendance::statusLabels()[$attendance->status] ?? $attendance->status,
                'late_minutes' => $attendance->late_minutes,
                'check_in_label' => $attendance->check_in_at?->format('H:i').' WIB',
                'check_out_label' => $attendance->check_out_at?->format('H:i').' WIB',
                'photo_url' => $attendance->photo_watermark_path ? route('attendance.photo', ['attendance' => $attendance->id, 'type' => 'checkin']) : null,
                'notes' => $attendance->notes,
            ],
        ]);
    }

    public function checkoutMember(Request $request, Attendance $attendance): JsonResponse
    {
        /** @var User $pj */
        $pj = $request->user();
        $pj->load('division');

        Gate::authorize('viewAttendance', $attendance);

        if (! in_array($attendance->status, Attendance::PAYABLE_STATUSES, true)) {
            return response()->json(['ok' => false, 'message' => 'Hanya anggota Hadir/Terlambat yang dapat melakukan Check-Out.'], 422);
        }

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'gps_accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'photo' => ['nullable', 'image', 'max:8192'],
            'photo_base64' => ['nullable', 'string'],
        ]);

        $today = now();
        $session = PjVerificationSession::query()
            ->where('pj_user_id', $pj->id)
            ->where('division_id', $pj->division_id)
            ->where('shift_id', $attendance->shift_id)
            ->whereDate('session_date', $today->toDateString())
            ->where('status', PjVerificationSession::STATUS_VALID)
            ->where('expires_at', '>', $today)
            ->latest('id')
            ->first();

        if (! $session) {
            return response()->json([
                'ok' => false,
                'message' => 'Sesi verifikasi PJ belum aktif atau sudah kedaluwarsa. Lakukan verifikasi lokasi & wajah sebelum Check-Out.',
            ], 403);
        }

        $photoSource = $request->file('photo') ?? ($validated['photo_base64'] ?? null);
        if (empty($photoSource)) {
            return response()->json(['ok' => false, 'message' => 'Foto bukti Check-Out wajib diambil langsung dari kamera.'], 422);
        }

        $lat = isset($validated['latitude']) ? (float) $validated['latitude'] : (float) $session->latitude;
        $lng = isset($validated['longitude']) ? (float) $validated['longitude'] : (float) $session->longitude;
        $acc = isset($validated['gps_accuracy_meters']) ? (float) $validated['gps_accuracy_meters'] : $session->gps_accuracy_meters;

        $geoResult = $this->geofencing->validate($lat, $lng, $acc);
        if (! $geoResult['valid']) {
            return response()->json(['ok' => false, 'message' => $geoResult['reason']], 422);
        }

        $attendance->load('member');
        $checkoutPhotoPath = $this->watermark->processAndStore($photoSource, [
            'member' => $attendance->member,
            'division' => $pj->division,
            'recorder' => $pj,
            'latitude' => $lat,
            'longitude' => $lng,
            'distance_meters' => $geoResult['distance_meters'],
            'captured_at' => $today,
            'type' => 'CHECK-OUT',
            'is_admin_override' => false,
        ]);

        $attendance->forceFill([
            'check_out_at' => $today,
            'checkout_photo_watermark_path' => $checkoutPhotoPath,
        ])->save();

        $this->auditLogger->log(
            eventType: 'attendance_checkout',
            description: "PJ {$pj->name} mencatat Check-Out untuk {$attendance->member->full_name}.",
            user: $pj,
            divisionId: $pj->division_id,
            metadata: ['attendance_id' => $attendance->id, 'member_id' => $attendance->member_id],
            request: $request,
        );

        return response()->json([
            'ok' => true,
            'message' => "Check-Out {$attendance->member->full_name} berhasil dicatat.",
            'check_out_label' => $attendance->check_out_at->format('H:i').' WIB',
            'checkout_photo_url' => route('attendance.photo', ['attendance' => $attendance->id, 'type' => 'checkout']),
        ]);
    }

    public function history(Request $request): View
    {
        /** @var User $pj */
        $pj = $request->user();
        $pj->load('division');

        $date = $request->query('date');
        $status = $request->query('status');

        $query = Attendance::query()
            ->with(['member', 'shift', 'recordedByPj'])
            ->forDivision($pj->division_id)
            ->orderByDesc('attendance_date')
            ->orderByDesc('id');

        if ($date) {
            $query->whereDate('attendance_date', $date);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $attendances = $query->paginate(20)->withQueryString();

        return view('pj.history', compact('pj', 'attendances', 'date', 'status'));
    }
}
