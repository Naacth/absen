<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Member;
use App\Models\Shift;
use App\Services\FonnteService;
use Illuminate\Console\Command;

class CheckMissedShiftDeadlinesCommand extends Command
{
    protected $signature = 'sppg:check-missed-deadlines';

    protected $description = 'Kirim notifikasi Fonnte WhatsApp untuk divisi yang belum menyelesaikan absensi melewati batas toleransi shift.';

    public function handle(FonnteService $fonnte): int
    {
        $today = now();
        $dateStr = $today->toDateString();

        $shifts = Shift::query()->where('is_active', true)->get();
        $divisions = Division::query()->where('is_active', true)->get();
        $alertsSent = 0;

        foreach ($shifts as $shift) {
            $deadline = $shift->startCarbonForDate($today)->addMinutes($shift->attendance_deadline_minutes);
            $shiftEnd = $shift->endCarbonForDate($today);

            if ($today->lessThan($deadline) || $today->greaterThan($shiftEnd)) {
                continue;
            }

            foreach ($divisions as $division) {
                $totalActive = Member::query()
                    ->where('division_id', $division->id)
                    ->where('status', Member::STATUS_ACTIVE)
                    ->count();

                if ($totalActive === 0) {
                    continue;
                }

                $recorded = Attendance::query()
                    ->where('division_id', $division->id)
                    ->where('shift_id', $shift->id)
                    ->whereDate('attendance_date', $dateStr)
                    ->count();

                if ($recorded < $totalActive) {
                    $fonnte->alertDivisionMissedDeadline($division, $shift, $recorded, $totalActive);
                    $alertsSent++;
                }
            }
        }

        $this->info("Pengecekan selesai. Peringatan terkirim: {$alertsSent}");

        return self::SUCCESS;
    }
}
