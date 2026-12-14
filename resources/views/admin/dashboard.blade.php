@extends('layouts.app')

@section('title', 'Ringkasan Koordinator SPPG')
@section('header', 'Dashboard Koordinator SPPG')
@section('subheader', 'Monitoring Kehadiran Lintas Divisi, Sesi PJ, & Audit Log — '.now()->translatedFormat('l, d F Y'))

@section('content')
<div class="space-y-6">
    @if($lockedPjs->isNotEmpty())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="text-sm font-bold text-rose-800">Peringatan: {{ $lockedPjs->count() }} Akun PJ Terkunci Liveness</div>
                <div class="text-xs text-rose-700">
                    @foreach($lockedPjs as $lpj)
                        {{ $lpj->name }} ({{ $lpj->division?->name }}) s/d {{ $lpj->liveness_locked_until->format('H:i') }} WIB{{ !$loop->last ? ', ' : '' }}
                    @endforeach
                </div>
            </div>
            <a href="{{ route('admin.pj-accounts.index') }}" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold whitespace-nowrap">
                Kelola & Buka Kunci
            </a>
        </div>
    @endif

    {{-- Metric Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-500">Total Relawan</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $totalMembers }}</div>
            <div class="text-[11px] text-slate-400">{{ $totalDivisions }} Divisi Aktif</div>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm">
            <div class="text-xs text-emerald-700 font-semibold">Hadir Hari Ini</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $statusSummary['hadir'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-sm">
            <div class="text-xs text-amber-700 font-semibold">Terlambat</div>
            <div class="text-2xl font-bold text-amber-700 mt-1">{{ $statusSummary['terlambat'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-sky-200 p-4 shadow-sm">
            <div class="text-xs text-sky-700 font-semibold">Izin</div>
            <div class="text-2xl font-bold text-sky-700 mt-1">{{ $statusSummary['izin'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-purple-200 p-4 shadow-sm">
            <div class="text-xs text-purple-700 font-semibold">Sakit</div>
            <div class="text-2xl font-bold text-purple-700 mt-1">{{ $statusSummary['sakit'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-rose-200 p-4 shadow-sm">
            <div class="text-xs text-rose-700 font-semibold">Alpha</div>
            <div class="text-2xl font-bold text-rose-700 mt-1">{{ $statusSummary['alpha'] }}</div>
        </div>
    </div>

    {{-- Progress Divisi & Sesi PJ Aktif --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Progres Absensi Per Divisi</h2>
                <a href="{{ route('admin.attendances.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat Detail</a>
            </div>
            <div class="space-y-3.5">
                @foreach($divisions as $div)
                    @php($pct = $div->active_members_count > 0 ? round(($div->today_recorded / $div->active_members_count) * 100) : 0)
                    <div>
                        <div class="flex items-center justify-between text-sm mb-1">
                            <div>
                                <span class="font-semibold text-slate-900">{{ $div->name }}</span>
                                <span class="text-xs text-slate-400">({{ $div->code }})</span>
                            </div>
                            <span class="text-xs font-bold text-slate-700">{{ $div->today_recorded }} / {{ $div->active_members_count }} ({{ $pct }}%)</span>
                        </div>
                        <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
            <h2 class="font-bold text-slate-900">Sesi Vermuk PJ Aktif</h2>
            @forelse($activeSessions as $sess)
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs space-y-1">
                    <div class="font-bold text-emerald-900">{{ $sess->pjUser->name }}</div>
                    <div class="text-emerald-700">{{ $sess->division->name }} • {{ $sess->shift->name }}</div>
                    <div class="text-slate-600">Liveness: <strong>{{ number_format($sess->liveness_score, 2) }}</strong> • Jarak: {{ number_format($sess->distance_meters, 1) }} m</div>
                    <div class="text-slate-500">Berlaku s/d {{ $sess->expires_at->format('H:i:s') }} WIB</div>
                </div>
            @empty
                <div class="text-xs text-slate-400 py-6 text-center">Belum ada sesi verifikasi PJ yang sedang aktif saat ini.</div>
            @endforelse
            <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500">
                Lokasi Geofence: <strong>{{ $geofence->location_name }}</strong> (Radius {{ $geofence->radius_meters }} m)
            </div>
        </div>
    </div>

    {{-- Recent Audit Logs --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Aktivitas & Audit Log Terbaru</h2>
            <a href="{{ route('admin.audit-logs.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Semua Log</a>
        </div>
        <div class="divide-y divide-slate-100 text-sm">
            @forelse($recentLogs as $log)
                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <div>
                        <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold uppercase mr-1.5
                            {{ $log->severity === 'critical' ? 'bg-rose-100 text-rose-700' : ($log->severity === 'warning' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                            {{ $log->event_type }}
                        </span>
                        <span class="text-slate-800">{{ $log->description }}</span>
                    </div>
                    <div class="text-xs text-slate-400 whitespace-nowrap">{{ $log->created_at->format('d/m H:i:s') }} WIB</div>
                </div>
            @empty
                <div class="py-6 text-center text-xs text-slate-400">Belum ada aktivitas tercatat.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
