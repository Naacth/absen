@extends('layouts.app')

@section('title', 'Monitoring Absensi')
@section('header', 'Monitoring Absensi & Admin Override')
@section('subheader', 'Pantau bukti foto watermark semua divisi, koreksi status, atau lakukan Admin Override darurat')

@section('content')
<div class="space-y-5">
    {{-- Filter & Actions --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-2.5">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal</label>
                <input type="date" name="date" value="{{ $date }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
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
        </form>

        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="document.getElementById('override-panel').classList.toggle('hidden')"
                    class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">
                + Admin Override Darurat
            </button>
            <form method="POST" action="{{ route('admin.attendances.auto-alpha') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                    Jalankan Auto-Alpha Shift Selesai
                </button>
            </form>
        </div>
    </div>

    {{-- Admin Override Form --}}
    <div id="override-panel" class="hidden bg-amber-50 rounded-2xl border border-amber-200 p-5">
        <h2 class="font-bold text-amber-900 mb-3">Admin Override (Pencatatan Darurat Tanpa Sesi PJ)</h2>
        <form method="POST" action="{{ route('admin.attendances.override') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Relawan</label>
                <select name="member_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($members as $m)
                        <option value="{{ $m->id }}">{{ $m->full_name }} ({{ $m->division->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Shift</label>
                <select name="shift_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                <input type="date" name="attendance_date" value="{{ now()->toDateString() }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                <select name="status" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="hadir">HADIR</option>
                    <option value="terlambat">TERLAMBAT</option>
                    <option value="izin">IZIN</option>
                    <option value="sakit">SAKIT</option>
                    <option value="alpha">ALPHA</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Bukti (Opsional, otomatis watermark)</label>
                <input type="file" name="photo" accept="image/*" class="w-full text-xs bg-white rounded-xl border border-slate-300 p-1.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Override (Wajib Audit)</label>
                <input type="text" name="notes" required placeholder="mis. PJ Utama & Cadangan sakit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">
                    Simpan Admin Override
                </button>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-y border-slate-200">
                <tr>
                    <th class="px-3 py-2.5">Tanggal / Shift</th>
                    <th class="px-3 py-2.5">Relawan / Divisi</th>
                    <th class="px-3 py-2.5">Pencatat</th>
                    <th class="px-3 py-2.5">Status</th>
                    <th class="px-3 py-2.5">Bukti Foto</th>
                    <th class="px-3 py-2.5">Koreksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($attendances as $att)
                    <tr>
                        <td class="px-3 py-2.5 text-xs">
                            <div class="font-semibold">{{ $att->attendance_date->format('d/m/Y') }}</div>
                            <div class="text-slate-500">{{ $att->shift->name }}</div>
                        </td>
                        <td class="px-3 py-2.5">
                            <div class="font-semibold text-slate-900">{{ $att->member->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $att->division->name }} • {{ $att->member->nik }}</div>
                        </td>
                        <td class="px-3 py-2.5 text-xs">
                            <div>{{ $att->recordedByPj->name }}</div>
                            @if($att->is_admin_override)
                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">ADMIN OVERRIDE</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-xs">
                            <span class="px-2 py-0.5 rounded-full font-bold uppercase bg-slate-100 text-slate-800">{{ $att->status }}</span>
                            @if($att->late_minutes > 0)
                                <div class="text-amber-700 mt-0.5">Telat {{ $att->late_minutes }} mnt</div>
                            @endif
                            @if($att->distance_meters !== null)
                                <div class="text-slate-400">{{ number_format($att->distance_meters, 1) }} m</div>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-xs space-y-1">
                            @if($att->photo_watermark_path)
                                <div><button type="button" onclick="openPhotoLightbox('{{ route('attendance.photo', ['attendance' => $att->id, 'type' => 'checkin']) }}', 'Bukti Masuk: {{ e($att->member->full_name) }}')" class="text-emerald-700 font-semibold hover:underline">Foto Masuk</button></div>
                            @endif
                            @if($att->checkout_photo_watermark_path)
                                <div><button type="button" onclick="openPhotoLightbox('{{ route('attendance.photo', ['attendance' => $att->id, 'type' => 'checkout']) }}', 'Bukti Pulang: {{ e($att->member->full_name) }}')" class="text-sky-700 font-semibold hover:underline">Foto Pulang</button></div>
                            @endif
                        </td>
                        <td class="px-3 py-2.5">
                            <form method="POST" action="{{ route('admin.attendances.update', $att) }}" class="flex items-center gap-1.5">
                                @csrf @method('PUT')
                                <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    @foreach(['hadir', 'terlambat', 'izin', 'sakit', 'alpha'] as $st)
                                        <option value="{{ $st }}" @selected($att->status === $st)>{{ strtoupper($st) }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="is_validated" value="1">
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-semibold">Ubah</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center text-slate-400">Belum ada data absensi untuk filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $attendances->links() }}</div>
    </div>
</div>
@endsection
