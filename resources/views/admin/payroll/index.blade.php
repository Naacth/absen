@extends('layouts.app')

@section('title', 'Rekap Payroll Divisi')
@section('header', 'Payroll Terintegrasi Per Divisi')
@section('subheader', 'Kalkulasi otomatis dari absensi tervalidasi (Hadir & Terlambat) • Riwayat perpindahan divisi tetap terjaga')

@section('content')
<div class="space-y-5">
    {{-- Filter & Export --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-2.5">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="{{ $startDate->toDateString() }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Selesai</label>
                <input type="date" name="end_date" value="{{ $endDate->toDateString() }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Divisi</label>
                <select name="division_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Divisi</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}" @selected((string)$divisionId === (string)$div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Hitung Rekap</button>
        </form>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.payroll.export-excel', ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString(), 'division_id' => $divisionId]) }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                Ekspor Excel (.xlsx)
            </a>
            <a href="{{ route('admin.payroll.export-pdf', ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString(), 'division_id' => $divisionId]) }}"
               class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                Ekspor PDF
            </a>
        </div>
    </div>

    {{-- Live Preview Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-bold text-slate-900">Preview Kalkulasi Payroll ({{ $startDate->format('d/m/Y') }} – {{ $endDate->format('d/m/Y') }})</h2>
                <p class="text-xs text-slate-500">Total Relawan Dihitung: {{ $rows->count() }} • Total Honor Bersih: <strong class="text-emerald-700">Rp {{ number_format($rows->sum('net_pay'), 0, ',', '.') }}</strong></p>
            </div>

            <form method="POST" action="{{ route('admin.payroll.periods.store') }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="hidden" name="start_date" value="{{ $startDate->toDateString() }}">
                <input type="hidden" name="end_date" value="{{ $endDate->toDateString() }}">
                <input type="hidden" name="division_id" value="{{ $divisionId }}">
                <input type="text" name="title" required value="Payroll {{ $startDate->format('d M') }} - {{ $endDate->format('d M Y') }}"
                       class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs w-56">
                <button type="submit" @disabled($rows->isEmpty())
                        class="px-4 py-2 rounded-xl bg-slate-900 disabled:bg-slate-300 text-white text-xs font-bold">
                    Simpan Periode Payroll
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase border-y border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5">Divisi</th>
                        <th class="px-3 py-2.5">Relawan</th>
                        <th class="px-3 py-2.5 text-center">H / T / I / S / A</th>
                        <th class="px-3 py-2.5 text-right">Tarif/Hari</th>
                        <th class="px-3 py-2.5 text-right">Gross</th>
                        <th class="px-3 py-2.5 text-right">Bonus</th>
                        <th class="px-3 py-2.5 text-right">Potongan</th>
                        <th class="px-3 py-2.5 text-right">Net Honor</th>
                        <th class="px-3 py-2.5 text-center">Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        @php($proof = $proofCounts->get($row['division_id'].'-'.$row['member_id']))
                        <tr>
                            <td class="px-3 py-2.5 font-semibold">{{ $row['division_name'] }}</td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-900">{{ $row['member_name'] }}</div>
                                <div class="text-slate-400">{{ $row['member_nik'] }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-center font-mono">
                                {{ $row['hadir_days'] }} / {{ $row['terlambat_days'] }} / {{ $row['izin_days'] }} / {{ $row['sakit_days'] }} / {{ $row['alpha_days'] }}
                            </td>
                            <td class="px-3 py-2.5 text-right">Rp {{ number_format($row['base_rate_used'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2.5 text-right">Rp {{ number_format($row['gross_pay'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2.5 text-right text-emerald-700">+{{ number_format($row['attendance_bonus'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2.5 text-right text-rose-600">-{{ number_format($row['late_deduction'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2.5 text-right font-bold text-slate-900">Rp {{ number_format($row['net_pay'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2.5 text-center">
                                <a href="{{ route('admin.attendances.index', ['division_id' => $row['division_id'], 'date' => '']) }}"
                                   class="text-emerald-700 hover:underline font-semibold">
                                    {{ $proof ? $proof->total.' foto' : 'Cek' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-8 text-center text-slate-400">Belum ada data kehadiran tervalidasi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Saved & Approved Payroll Periods --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-3">
        <h2 class="font-bold text-slate-900">Riwayat Persetujuan Periode Payroll</h2>
        <div class="divide-y divide-slate-100 text-sm">
            @forelse($periods as $p)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <div class="font-bold text-slate-900">{{ $p->title }}</div>
                        <div class="text-xs text-slate-500">
                            {{ $p->start_date->format('d/m/Y') }} – {{ $p->end_date->format('d/m/Y') }}
                            • {{ $p->division?->name ?? 'Semua Divisi' }}
                            • {{ $p->total_members }} entri • Total: <strong>Rp {{ number_format((float)$p->total_amount, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($p->status === 'approved')
                            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">
                                DISETUJUI ({{ $p->approver?->name }})
                            </span>
                        @else
                            <form method="POST" action="{{ route('admin.payroll.periods.approve', $p) }}">
                                @csrf
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                                    Setujui Payroll
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-xs text-slate-400">Belum ada periode payroll yang disimpan.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
