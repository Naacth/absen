@extends('layouts.app')

@section('title', 'Master Divisi & Tarif Honor')
@section('header', 'Master Divisi & Skema Payroll')
@section('subheader', 'Kelola divisi operasional SPPG beserta tarif honor harian, tunjangan, dan potongan terlambat')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="font-bold text-slate-900 mb-4">Tambah Divisi Baru</h2>
        <form method="POST" action="{{ route('admin.divisions.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Divisi</label>
                <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kode Divisi</label>
                <input type="text" name="code" required placeholder="mis. LOGISTIK" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Tarif Harian / Per-Shift (Rp)</label>
                <input type="number" name="daily_rate" required min="0" value="110000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Tunjangan Kehadiran Penuh (Rp)</label>
                <input type="number" name="full_attendance_bonus" required min="0" value="50000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Potongan Telat (Rp)</label>
                    <input type="number" name="late_penalty_amount" required min="0" value="10000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tipe Potongan</label>
                    <select name="late_penalty_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="flat">Flat / Kejadian</option>
                        <option value="per_minute">Per Menit</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Deskripsi</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="rounded text-emerald-600">
                <span>Divisi Aktif</span>
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                Simpan Divisi
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-3">
        @foreach($divisions as $division)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <form method="POST" action="{{ route('admin.divisions.update', $division) }}" class="space-y-3">
                    @csrf @method('PUT')
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white text-xs font-bold">{{ $division->code }}</span>
                            <span class="font-bold text-slate-900 ml-1">{{ $division->name }}</span>
                            <span class="text-xs text-slate-500 ml-2">{{ $division->active_members_count }} Relawan • {{ $division->pj_users_count }} PJ</span>
                        </div>
                        <span class="text-xs font-semibold {{ $division->is_active ? 'text-emerald-700' : 'text-slate-400' }}">
                            {{ $division->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        <div class="col-span-2 sm:col-span-2">
                            <label class="block text-[11px] text-slate-500">Nama</label>
                            <input type="text" name="name" value="{{ $division->name }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500">Kode</label>
                            <input type="text" name="code" value="{{ $division->code }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500">Tarif Harian</label>
                            <input type="number" name="daily_rate" value="{{ (int) $division->daily_rate }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500">Tunjangan Penuh</label>
                            <input type="number" name="full_attendance_bonus" value="{{ (int) $division->full_attendance_bonus }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 items-end">
                        <div>
                            <label class="block text-[11px] text-slate-500">Potongan Telat</label>
                            <input type="number" name="late_penalty_amount" value="{{ (int) $division->late_penalty_amount }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500">Tipe</label>
                            <select name="late_penalty_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <option value="flat" @selected($division->late_penalty_type === 'flat')>Flat</option>
                                <option value="per_minute" @selected($division->late_penalty_type === 'per_minute')>Per Menit</option>
                            </select>
                        </div>
                        <label class="flex items-center gap-1.5 text-xs text-slate-700 pb-1.5">
                            <input type="checkbox" name="is_active" value="1" @checked($division->is_active) class="rounded text-emerald-600">
                            <span>Aktif</span>
                        </label>
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                            Update Divisi
                        </button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
