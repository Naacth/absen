@extends('layouts.app')

@section('title', 'Riwayat Absensi Divisi')
@section('header', 'Riwayat Absensi: '.$pj->division->name)
@section('subheader', 'Histori kehadiran khusus divisi Anda')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal</label>
            <input type="date" name="date" value="{{ $date }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
            <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                @foreach(['hadir', 'terlambat', 'izin', 'sakit', 'alpha'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ strtoupper($st) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Filter</button>
        <a href="{{ route('pj.history') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm text-slate-700">Reset</a>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-y border-slate-200">
                <tr>
                    <th class="px-3 py-2.5">Tanggal</th>
                    <th class="px-3 py-2.5">Relawan</th>
                    <th class="px-3 py-2.5">Shift</th>
                    <th class="px-3 py-2.5">Status</th>
                    <th class="px-3 py-2.5">Masuk / Pulang</th>
                    <th class="px-3 py-2.5">Bukti Watermark</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($attendances as $item)
                    <tr>
                        <td class="px-3 py-2.5 whitespace-nowrap">{{ $item->attendance_date->format('d/m/Y') }}</td>
                        <td class="px-3 py-2.5">
                            <div class="font-semibold text-slate-900">{{ $item->member->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $item->member->nik }}</div>
                        </td>
                        <td class="px-3 py-2.5 text-xs">{{ $item->shift->name }}</td>
                        <td class="px-3 py-2.5">
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold uppercase bg-slate-100 text-slate-800">
                                {{ $item->status }}
                            </span>
                            @if($item->late_minutes > 0)
                                <div class="text-[11px] text-amber-700">{{ $item->late_minutes }} menit</div>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-xs">
                            <div>Masuk: {{ $item->check_in_at ? $item->check_in_at->format('H:i').' WIB' : '-' }}</div>
                            <div>Pulang: {{ $item->check_out_at ? $item->check_out_at->format('H:i').' WIB' : '-' }}</div>
                        </td>
                        <td class="px-3 py-2.5 text-xs space-x-2">
                            @if($item->photo_watermark_path)
                                <button type="button" onclick="openPhotoLightbox('{{ route('attendance.photo', ['attendance' => $item->id, 'type' => 'checkin']) }}', 'Bukti Masuk: {{ e($item->member->full_name) }}')" class="text-emerald-700 font-semibold hover:underline">Masuk</button>
                            @endif
                            @if($item->checkout_photo_watermark_path)
                                <button type="button" onclick="openPhotoLightbox('{{ route('attendance.photo', ['attendance' => $item->id, 'type' => 'checkout']) }}', 'Bukti Pulang: {{ e($item->member->full_name) }}')" class="text-sky-700 font-semibold hover:underline">Pulang</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center text-slate-400">Belum ada riwayat absensi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $attendances->links() }}
</div>
@endsection
