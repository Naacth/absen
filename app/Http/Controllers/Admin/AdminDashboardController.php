<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\GeofenceSetting;
use App\Models\Member;
use App\Models\PjVerificationSession;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        $totalMembers = Member::query()->active()->count();
        $totalDivisions = Division::query()->where('is_active', true)->count();
        $todayAttendances = Attendance::query()->whereDate('attendance_date', $today)->get();

        $statusSummary = [
            'hadir' => $todayAttendances->where('status', Attendance::STATUS_HADIR)->count(),
            'terlambat' => $todayAttendances->where('status', Attendance::STATUS_TERLAMBAT)->count(),
            'izin' => $todayAttendances->where('status', Attendance::STATUS_IZIN)->count(),
            'sakit' => $todayAttendances->where('status', Attendance::STATUS_SAKIT)->count(),
            'alpha' => $todayAttendances->where('status', Attendance::STATUS_ALPHA)->count(),
        ];

        $divisions = Division::query()
            ->withCount(['activeMembers'])
            ->with(['pjUsers' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->map(function (Division $division) use ($todayAttendances) {
                $divAtt = $todayAttendances->where('division_id', $division->id);
                $division->today_recorded = $divAtt->unique('member_id')->count();
                $division->today_hadir = $divAtt->whereIn('status', Attendance::PAYABLE_STATUSES)->count();

                return $division;
            });

        $activeSessions = PjVerificationSession::query()
            ->with(['pjUser', 'division', 'shift'])
            ->where('status', PjVerificationSession::STATUS_VALID)
            ->where('expires_at', '>', now())
            ->latest('verified_at')
            ->get();

        $recentLogs = AuditLog::query()
            ->with(['user', 'division'])
            ->latest('created_at')
            ->limit(12)
            ->get();

        $lockedPjs = User::query()
            ->with('division')
            ->where('role', User::ROLE_PJ)
            ->where('liveness_locked_until', '>', now())
            ->get();

        $geofence = GeofenceSetting::current();

        return view('admin.dashboard', compact(
            'today',
            'totalMembers',
            'totalDivisions',
            'statusSummary',
            'divisions',
            'activeSessions',
            'recentLogs',
            'lockedPjs',
            'geofence',
        ));
    }
}
