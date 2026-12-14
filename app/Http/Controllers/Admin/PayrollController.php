<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\PayrollPeriod;
use App\Services\PayrollService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollService $payrollService,
    ) {}

    public function index(Request $request): View
    {
        $startDate = Carbon::parse($request->query('start_date', now()->startOfMonth()->toDateString()));
        $endDate = Carbon::parse($request->query('end_date', now()->toDateString()));
        $divisionId = $request->query('division_id') ? (int) $request->query('division_id') : null;

        if ($endDate->lessThan($startDate)) {
            $endDate = $startDate->copy();
        }

        $rows = $this->payrollService->calculatePreview($startDate, $endDate, $divisionId);
        $divisions = Division::query()->orderBy('name')->get();
        $periods = PayrollPeriod::query()
            ->with(['division', 'approver'])
            ->latest('id')
            ->limit(15)
            ->get();

        // Proof photos in range for quick audit link
        $proofCounts = Attendance::query()
            ->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereNotNull('photo_watermark_path')
            ->selectRaw('member_id, division_id, count(*) as total')
            ->groupBy('member_id', 'division_id')
            ->get()
            ->keyBy(fn ($item) => $item->division_id.'-'.$item->member_id);

        return view('admin.payroll.index', compact(
            'rows',
            'divisions',
            'periods',
            'startDate',
            'endDate',
            'divisionId',
            'proofCounts',
        ));
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $period = $this->payrollService->generatePeriod(
            title: $data['title'],
            startDate: Carbon::parse($data['start_date']),
            endDate: Carbon::parse($data['end_date']),
            divisionId: ! empty($data['division_id']) ? (int) $data['division_id'] : null,
            actor: $request->user(),
            notes: $data['notes'] ?? null,
        );

        return back()->with('success', "Draft payroll '{$period->title}' berhasil dibuat (Total: Rp ".number_format((float) $period->total_amount, 0, ',', '.').').');
    }

    public function approvePeriod(Request $request, PayrollPeriod $period): RedirectResponse
    {
        if ($period->status === PayrollPeriod::STATUS_APPROVED) {
            return back()->with('info', 'Periode payroll ini sudah disetujui sebelumnya.');
        }

        $this->payrollService->approvePeriod($period, $request->user());

        return back()->with('success', "Payroll '{$period->title}' telah disetujui.");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $startDate = Carbon::parse($request->query('start_date', now()->startOfMonth()->toDateString()));
        $endDate = Carbon::parse($request->query('end_date', now()->toDateString()));
        $divisionId = $request->query('division_id') ? (int) $request->query('division_id') : null;

        $rows = $this->payrollService->calculatePreview($startDate, $endDate, $divisionId);
        $title = "Rekap Payroll {$startDate->format('d-m-Y')} sd {$endDate->format('d-m-Y')}";
        $path = $this->payrollService->exportExcel($rows, $title);

        return response()->download($path, "payroll-sppg-{$startDate->format('Ymd')}-{$endDate->format('Ymd')}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function exportPdf(Request $request): Response
    {
        $startDate = Carbon::parse($request->query('start_date', now()->startOfMonth()->toDateString()));
        $endDate = Carbon::parse($request->query('end_date', now()->toDateString()));
        $divisionId = $request->query('division_id') ? (int) $request->query('division_id') : null;

        $rows = $this->payrollService->calculatePreview($startDate, $endDate, $divisionId);
        $division = $divisionId ? Division::query()->find($divisionId) : null;

        $pdf = Pdf::loadView('admin.payroll.pdf', [
            'rows' => $rows,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'division' => $division,
            'totalAmount' => $rows->sum('net_pay'),
            'printedAt' => now()->format('d/m/Y H:i:s').' WIB',
        ])->setPaper('a4', 'landscape');

        return $pdf->download("payroll-sppg-{$startDate->format('Ymd')}-{$endDate->format('Ymd')}.pdf");
    }
}
