<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Member;
use App\Models\Shift;
use App\Models\User;
use App\Services\AuditLoggerService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkAutoAlphaCommand extends Command
{
    protected $signature = 'sppg:mark-auto-alpha {--date= : Tanggal absensi (YYYY-MM-DD), default hari ini}';

    protected $description = 'Tandai anggota aktif tanpa absensi sebagai Alpha setelah shift berakhir.';

    public function handle(AuditLoggerService $auditLogger): int
    {
        $targetDate = $this->option('date')
            ? Carbon::parse($this->option('date'), config('app.timezone'))
            : now();

        $dateStr = $targetDate->toDateString();
        $now = now();

        $systemRecorder = User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->first();
        if (! $systemRecorder) {
            $this->warn('Tidak ada akun admin sebagai pencatat sistem.');

            return self::FAILURE;
        }

        $shifts = Shift::query()->where('is_active', true)->get();
        $divisions = Division::query()->where('is_active', true)->get();
        $markedCount = 0;

        foreach ($shifts as $shift) {
            $shiftEnd = $shift->endCarbonForDate($targetDate);
            if ($now->lessThan($shiftEnd)) {
                continue;
            }

            foreach ($divisions as $division) {
                $activeMembers = Member::query()
                    ->where('division_id', $division->id)
                    ->where('status', Member::STATUS_ACTIVE)
                    ->get();

                $existingMemberIds = Attendance::query()
                    ->where('division_id', $division->id)
                    ->where('shift_id', $shift->id)
                    ->whereDate('attendance_date', $dateStr)
                    ->pluck('member_id')
                    ->all();

                foreach ($activeMembers as $member) {
                    if (in_array($member->id, $existingMemberIds, true)) {
                        continue;
                    }

                    Attendance::query()->create([
                        'member_id' => $member->id,
                        'division_id' => $division->id,
                        'shift_id' => $shift->id,
                        'recorded_by_pj_id' => $systemRecorder->id,
                        'pj_session_id' => null,
                        'attendance_date' => $dateStr,
                        'status' => Attendance::STATUS_ALPHA,
                        'is_admin_override' => false,
                        'is_validated' => true,
                        'notes' => 'Ditandai Alpha otomatis oleh sistem setelah batas akhir shift.',
                    ]);

                    $markedCount++;
                }
            }
        }

        if ($markedCount > 0) {
            $auditLogger->log(
                eventType: 'attendance_auto_alpha',
                description: "Sistem menandai {$markedCount} anggota sebagai Alpha pada {$dateStr}.",
                user: $systemRecorder,
                severity: 'warning',
                metadata: ['date' => $dateStr, 'count' => $markedCount],
            );
        }

        $this->info("Selesai. Total ditandai Alpha: {$markedCount}");

        return self::SUCCESS;
    }
}
