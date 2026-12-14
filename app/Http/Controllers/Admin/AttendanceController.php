<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\GeofenceSetting;
use App\Models\Member;
use App\Models\Shift;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Services\WatermarkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
        private readonly WatermarkService $watermark,
    ) {}

    public function index(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $divisionId = $request->query('division_id');
        $status = $request->query('status');

        $query = Attendance::query()
            ->with(['member', 'division', 'shift', 'recordedByPj'])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id');

        if ($date) {
            $query->whereDate('attendance_date', $date);
        }
        if ($divisionId) {
            $query->where('division_id', $divisionId);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $attendances = $query->paginate(25)->withQueryString();
        $divisions = Division::query()->orderBy('name')->get();
        $shifts = Shift::query()->where('is_active', true)->orderBy('start_time')->get();
        $members = Member::query()->with('division')->active()->orderBy('full_name')->get();

        return view('admin.attendances.index', compact(
            'attendances',
            'divisions',
            'shifts',
            'members',
            'date',
            'divisionId',
            'status',
        ));
    }

    /**
     * Edge Case: Admin Override recording when Main & Backup PJ are unavailable.
     */
    public function adminOverride(Request $request): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $validated = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', Rule::in([
                Attendance::STATUS_HADIR,
                Attendance::STATUS_TERLAMBAT,
                Attendance::STATUS_IZIN,
                Attendance::STATUS_SAKIT,
                Attendance::STATUS_ALPHA,
            ])],
            'late_minutes' => ['nullable', 'integer', 'min:0'],
            'photo' => ['nullable', 'image', 'max:8192'],
            'notes' => ['required', 'string', 'max:500'],
        ]);

        /** @var Member $member */
        $member = Member::query()->with('division')->findOrFail($validated['member_id']);
        $geofence = GeofenceSetting::current();
        $now = now();

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->watermark->processAndStore($request->file('photo'), [
                'member' => $member,
                'division' => $member->division,
                'recorder' => $admin,
                'latitude' => (float) $geofence->latitude,
                'longitude' => (float) $geofence->longitude,
                'distance_meters' => 0.0,
                'captured_at' => $now,
                'type' => 'ADMIN-OVERRIDE',
                'is_admin_override' => true,
            ]);
        }

        $existing = Attendance::query()
            ->where('member_id', $member->id)
            ->where('shift_id', $validated['shift_id'])
            ->whereDate('attendance_date', $validated['attendance_date'])
            ->first();

        $attendance = Attendance::query()->updateOrCreate(
            [
                'member_id' => $member->id,
                'shift_id' => $validated['shift_id'],
                'attendance_date' => $validated['attendance_date'],
            ],
            [
                'division_id' => $member->division_id,
                'recorded_by_pj_id' => $admin->id,
                'pj_session_id' => null,
                'status' => $validated['status'],
                'check_in_at' => in_array($validated['status'], Attendance::PAYABLE_STATUSES, true) ? ($existing?->check_in_at ?? $now) : null,
                'late_minutes' => $validated['status'] === Attendance::STATUS_TERLAMBAT ? (int) ($validated['late_minutes'] ?? 0) : 0,
                'photo_watermark_path' => $photoPath ?? $existing?->photo_watermark_path,
                'latitude' => (float) $geofence->latitude,
                'longitude' => (float) $geofence->longitude,
                'distance_meters' => 0.0,
                'is_admin_override' => true,
                'is_validated' => true,
                'notes' => '[ADMIN OVERRIDE] '.$validated['notes'],
            ]
        );

        $this->auditLogger->log(
            eventType: 'attendance_admin_override',
            description: "Admin Override oleh {$admin->name} untuk {$member->full_name} ({$validated['status']}) pada {$validated['attendance_date']}.",
            user: $admin,
            divisionId: $member->division_id,
            severity: 'warning',
            metadata: ['attendance_id' => $attendance->id, 'notes' => $validated['notes']],
            request: $request,
        );

        return back()->with('success', "Admin Override untuk {$member->full_name} berhasil disimpan.");
    }

    public function updateStatus(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Attendance::STATUS_HADIR,
                Attendance::STATUS_TERLAMBAT,
                Attendance::STATUS_IZIN,
                Attendance::STATUS_SAKIT,
                Attendance::STATUS_ALPHA,
            ])],
            'late_minutes' => ['nullable', 'integer', 'min:0'],
            'is_validated' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $oldStatus = $attendance->status;
        $attendance->update([
            'status' => $validated['status'],
            'late_minutes' => $validated['status'] === Attendance::STATUS_TERLAMBAT ? (int) ($validated['late_minutes'] ?? $attendance->late_minutes) : 0,
            'is_validated' => $request->boolean('is_validated', true),
            'notes' => $validated['notes'] ?? $attendance->notes,
        ]);

        $this->auditLogger->log(
            eventType: 'attendance_status_changed',
            description: "Admin mengubah status absensi #{$attendance->id} dari {$oldStatus} menjadi {$attendance->status}.",
            user: $request->user(),
            divisionId: $attendance->division_id,
            severity: 'warning',
            metadata: ['attendance_id' => $attendance->id, 'old_status' => $oldStatus, 'new_status' => $attendance->status],
            request: $request,
        );

        return back()->with('success', 'Status absensi berhasil diperbarui.');
    }

    public function runAutoAlpha(): RedirectResponse
    {
        Artisan::call('sppg:mark-auto-alpha');

        return back()->with('success', 'Pengecekan Auto-Alpha selesai dijalankan: '.trim(Artisan::output()));
    }
}
