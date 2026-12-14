@extends('layouts.app')

@section('title', 'Audit Log & Log WhatsApp')
@section('header', 'Audit Log Keamanan & Notifikasi Fonnte')
@section('subheader', 'Rekam jejak login, skor liveness, pelanggaran geofence, perubahan absensi, dan pengiriman WhatsApp')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-4">
        <form method="GET" class="flex flex-wrap items-end gap-2.5">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Event</label>
                <select name="event_type" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Event</option>
                    @foreach($eventTypes as $et)
                        <option value="{{ $et }}" @selected($eventType === $et)>{{ $et }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Severity</label>
                <select name="severity" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach(['info', 'warning', 'critical'] as $sv)
                        <option value="{{ $sv }}" @selected($severity === $sv)>{{ strtoupper($sv) }}</option>
                    @endforeach
                </select>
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
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase border-y border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5">Waktu (WIB)</th>
                        <th class="px-3 py-2.5">Event</th>
                        <th class="px-3 py-2.5">Aktor / Divisi</th>
                        <th class="px-3 py-2.5">Deskripsi</th>
                        <th class="px-3 py-2.5">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-3 py-2.5 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded font-bold uppercase
                                    {{ $log->severity === 'critical' ? 'bg-rose-100 text-rose-700' : ($log->severity === 'warning' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $log->event_type }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold">{{ $log->user?->name ?? 'System' }}</div>
                                <div class="text-slate-400">{{ $log->division?->name ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $log->description }}</td>
                            <td class="px-3 py-2.5 text-slate-400">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Belum ada audit log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>

    {{-- WhatsApp Fonnte Log --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <h2 class="font-bold text-slate-900">Riwayat Notifikasi WhatsApp (Fonnte API)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase border-y border-slate-200">
                    <tr>
                        <th class="px-3 py-2">Waktu</th>
                        <th class="px-3 py-2">Tujuan</th>
                        <th class="px-3 py-2">Event</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Pesan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($whatsappLogs as $wa)
                        <tr>
                            <td class="px-3 py-2 whitespace-nowrap">{{ $wa->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="px-3 py-2 font-mono">{{ $wa->recipient_phone }}</td>
                            <td class="px-3 py-2 font-semibold">{{ $wa->event_type }}</td>
                            <td class="px-3 py-2">
                                <span class="px-2 py-0.5 rounded font-bold uppercase
                                    {{ $wa->status === 'sent' ? 'bg-emerald-100 text-emerald-700' : ($wa->status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $wa->status }}
                                </span>
                            </td>
                            <td class="px-3 py-2 whitespace-pre-line text-slate-600">{{ $wa->message }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Belum ada notifikasi WhatsApp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
