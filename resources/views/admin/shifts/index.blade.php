@extends('layouts.app')

@section('title', 'Aturan Shift')
@section('header', 'Master Shift & Toleransi Keterlambatan')
@section('subheader', 'Jam mulai shift digunakan oleh server untuk menghitung menit keterlambatan dan peringatan batas waktu absen')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="font-bold text-slate-900 mb-4">Tambah Shift Baru</h2>
        <form method="POST" action="{{ route('admin.shifts.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Shift</label>
                <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kode Shift</label>
                <input type="text" name="code" required placeholder="SHIFT-MALAM" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Jam Mulai</label>
                    <input type="time" name="start_time" required value="06:00" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Jam Selesai</label>
                    <input type="time" name="end_time" required value="14:00" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Toleransi Telat (Mnt)</label>
                    <input type="number" name="late_tolerance_minutes" required value="15" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Batas Alert WA (Mnt)</label>
                    <input type="number" name="attendance_deadline_minutes" required value="60" min="5" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="rounded text-emerald-600">
                <span>Shift Aktif</span>
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                Tambah Shift
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-3">
        @foreach($shifts as $shift)
            <form method="POST" action="{{ route('admin.shifts.update', $shift) }}"
                  class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <input type="text" name="name" value="{{ $shift->name }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold">
                    <input type="text" name="code" value="{{ $shift->code }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs uppercase">
                    <div class="flex items-center gap-2">
                        <input type="time" name="start_time" value="{{ substr($shift->start_time, 0, 5) }}" required class="flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                        <span class="text-xs text-slate-400">s/d</span>
                        <input type="time" name="end_time" value="{{ substr($shift->end_time, 0, 5) }}" required class="flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 items-center">
                    <div>
                        <label class="block text-[11px] text-slate-500">Toleransi Telat (Mnt)</label>
                        <input type="number" name="late_tolerance_minutes" value="{{ $shift->late_tolerance_minutes }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500">Batas Alert WA (Mnt)</label>
                        <input type="number" name="attendance_deadline_minutes" value="{{ $shift->attendance_deadline_minutes }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    </div>
                    <label class="flex items-center gap-1.5 text-xs text-slate-700 pt-4">
                        <input type="checkbox" name="is_active" value="1" @checked($shift->is_active) class="rounded text-emerald-600">
                        <span>Aktif</span>
                    </label>
                    <button type="submit" class="mt-4 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                        Simpan Shift
                    </button>
                </div>
            </form>
        @endforeach
    </div>
</div>
@endsection
