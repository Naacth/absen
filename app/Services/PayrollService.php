<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Member;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class PayrollService
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Build dynamic preview rows grouped by member + historical division_id (FR-06 & Edge Case).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function calculatePreview(Carbon $startDate, Carbon $endDate, ?int $divisionId = null): Collection
    {
        $query = Attendance::query()
            ->with(['member', 'division'])
            ->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($divisionId !== null) {
            $query->where('division_id', $divisionId);
        }

        $attendances = $query->get();

        // Group by (division_id + member_id) so member transfers mid-period preserve prior division rates!
        $grouped = $attendances->groupBy(fn (Attendance $a) => $a->division_id.'-'.$a->member_id);

        $rows = collect();

        foreach ($grouped as $items) {
            /** @var Attendance $first */
            $first = $items->first();
            /** @var Member|null $member */
            $member = $first->member;
            /** @var Division|null $division */
            $division = $first->division;

            if (! $member || ! $division) {
                continue;
            }

            $validatedPayable = $items->filter(
                fn (Attendance $a) => $a->is_validated && in_array($a->status, Attendance::PAYABLE_STATUSES, true)
            );

            $hadirDays = $validatedPayable->where('status', Attendance::STATUS_HADIR)->count();
            $terlambatDays = $validatedPayable->where('status', Attendance::STATUS_TERLAMBAT)->count();
            $izinDays = $items->where('status', Attendance::STATUS_IZIN)->count();
            $sakitDays = $items->where('status', Attendance::STATUS_SAKIT)->count();
            $alphaDays = $items->where('status', Attendance::STATUS_ALPHA)->count();
            $totalLateMinutes = (int) $validatedPayable->sum('late_minutes');

            $payableDays = $hadirDays + $terlambatDays;
            $baseRate = $member->custom_rate !== null
                ? (float) $member->custom_rate
                : (float) $division->daily_rate;

            $grossPay = round($payableDays * $baseRate, 2);

            // Full attendance bonus if member worked at least 1 day with zero alpha/izin/sakit/terlambat
            $attendanceBonus = ($hadirDays > 0 && $terlambatDays === 0 && $alphaDays === 0 && $izinDays === 0 && $sakitDays === 0)
                ? (float) $division->full_attendance_bonus
                : 0.0;

            $lateDeduction = 0.0;
            if ($terlambatDays > 0 && (float) $division->late_penalty_amount > 0) {
                $lateDeduction = $division->late_penalty_type === 'per_minute'
                    ? round($totalLateMinutes * (float) $division->late_penalty_amount, 2)
                    : round($terlambatDays * (float) $division->late_penalty_amount, 2);
            }

            $netPay = max(0.0, round($grossPay + $attendanceBonus - $lateDeduction, 2));

            $rows->push([
                'member_id' => $member->id,
                'member_name' => $member->full_name,
                'member_nik' => $member->nik,
                'member_position' => $member->position,
                'division_id' => $division->id,
                'division_name' => $division->name,
                'division_code' => $division->code,
                'hadir_days' => $hadirDays,
                'terlambat_days' => $terlambatDays,
                'izin_days' => $izinDays,
                'sakit_days' => $sakitDays,
                'alpha_days' => $alphaDays,
                'total_late_minutes' => $totalLateMinutes,
                'base_rate_used' => $baseRate,
                'gross_pay' => $grossPay,
                'attendance_bonus' => $attendanceBonus,
                'late_deduction' => $lateDeduction,
                'net_pay' => $netPay,
            ]);
        }

        return $rows->sortBy(['division_name', 'member_name'])->values();
    }

    public function generatePeriod(
        string $title,
        Carbon $startDate,
        Carbon $endDate,
        ?int $divisionId,
        User $actor,
        ?string $notes = null,
    ): PayrollPeriod {
        $rows = $this->calculatePreview($startDate, $endDate, $divisionId);

        return DB::transaction(function () use ($title, $startDate, $endDate, $divisionId, $rows, $actor, $notes) {
            $period = PayrollPeriod::query()->create([
                'division_id' => $divisionId,
                'title' => $title,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => PayrollPeriod::STATUS_DRAFT,
                'total_amount' => $rows->sum('net_pay'),
                'total_members' => $rows->count(),
                'notes' => $notes,
            ]);

            foreach ($rows as $row) {
                PayrollItem::query()->create([
                    'payroll_period_id' => $period->id,
                    'member_id' => $row['member_id'],
                    'division_id' => $row['division_id'],
                    'hadir_days' => $row['hadir_days'],
                    'terlambat_days' => $row['terlambat_days'],
                    'izin_days' => $row['izin_days'],
                    'sakit_days' => $row['sakit_days'],
                    'alpha_days' => $row['alpha_days'],
                    'total_late_minutes' => $row['total_late_minutes'],
                    'base_rate_used' => $row['base_rate_used'],
                    'gross_pay' => $row['gross_pay'],
                    'attendance_bonus' => $row['attendance_bonus'],
                    'late_deduction' => $row['late_deduction'],
                    'net_pay' => $row['net_pay'],
                ]);
            }

            $this->auditLogger->log(
                eventType: 'payroll_generated',
                description: "Draft rekap payroll '{$title}' dibuat ({$rows->count()} entri, total Rp ".number_format((float) $period->total_amount, 0, ',', '.').').',
                user: $actor,
                divisionId: $divisionId,
                metadata: ['payroll_period_id' => $period->id],
            );

            return $period;
        });
    }

    public function approvePeriod(PayrollPeriod $period, User $approver): PayrollPeriod
    {
        $period->forceFill([
            'status' => PayrollPeriod::STATUS_APPROVED,
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ])->save();

        $this->auditLogger->log(
            eventType: 'payroll_approved',
            description: "Rekap payroll '{$period->title}' disetujui oleh {$approver->name}.",
            user: $approver,
            divisionId: $period->division_id,
            metadata: [
                'payroll_period_id' => $period->id,
                'total_amount' => $period->total_amount,
            ],
        );

        return $period;
    }

    /**
     * Export payroll rows into an .xlsx file in temp storage and return file path.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function exportExcel(Collection $rows, string $title): string
    {
        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $filePath = $tempDir.'/payroll-'.now()->format('YmdHis').'-'.uniqid().'.xlsx';

        $writer = new Writer();
        $writer->openToFile($filePath);

        $writer->addRow(Row::fromValues([$title.' - SPPG Curug Cukanggalih 2']));
        $writer->addRow(Row::fromValues([
            'Divisi',
            'Kode Divisi',
            'NIK',
            'Nama Relawan',
            'Posisi',
            'Hadir',
            'Terlambat',
            'Izin',
            'Sakit',
            'Alpha',
            'Menit Telat',
            'Tarif Harian (Rp)',
            'Honor Kotor (Rp)',
            'Tunjangan Penuh (Rp)',
            'Potongan Telat (Rp)',
            'Total Diterima (Rp)',
        ]));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues([
                $row['division_name'],
                $row['division_code'],
                $row['member_nik'],
                $row['member_name'],
                $row['member_position'] ?? '-',
                (int) $row['hadir_days'],
                (int) $row['terlambat_days'],
                (int) $row['izin_days'],
                (int) $row['sakit_days'],
                (int) $row['alpha_days'],
                (int) $row['total_late_minutes'],
                (float) $row['base_rate_used'],
                (float) $row['gross_pay'],
                (float) $row['attendance_bonus'],
                (float) $row['late_deduction'],
                (float) $row['net_pay'],
            ]));
        }

        $writer->close();

        return $filePath;
    }
}
