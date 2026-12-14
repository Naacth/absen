@extends('layouts.app')

@section('title', 'Akun PJ Divisi')
@section('header', 'Manajemen Akun PJ Divisi (Utama & Cadangan)')
@section('subheader', 'Atur penugasan PJ, aktifkan PJ Cadangan saat PJ Utama berhalangan, dan buka kunci verifikasi wajah')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="font-bold text-slate-900 mb-4">Buat Akun PJ Divisi</h2>
        <form method="POST" action="{{ route('admin.pj-accounts.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Divisi yang Ditangani</label>
                <select name="division_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}">{{ $div->name }} ({{ $div->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap PJ</label>
                <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">NIK</label>
                <input type="text" name="nik" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Email Login</label>
                <input type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">No. WhatsApp</label>
                <input type="text" name="phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Password Awal</label>
                <input type="password" name="password" required minlength="6" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_backup_pj" value="1" class="rounded text-emerald-600">
                <span>Tandai sebagai PJ Cadangan</span>
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                Buat Akun PJ
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-3">
        @foreach($pjUsers as $pj)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $pj->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $pj->is_backup_pj ? 'bg-sky-100 text-sky-700' : 'bg-emerald-100 text-emerald-700' }}">
                            {{ $pj->is_backup_pj ? 'PJ CADANGAN' : 'PJ UTAMA' }}
                        </span>
                        @if($pj->is_backup_pj)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $pj->is_backup_active ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600' }}">
                                {{ $pj->is_backup_active ? 'AKTIF BERTUGAS' : 'STANDBY' }}
                            </span>
                        @endif
                        @if($pj->isLivenessLocked())
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700">
                                TERKUNCI VERMUK
                            </span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-600">
                        Divisi: <strong>{{ $pj->division?->name ?? '-' }}</strong> • {{ $pj->email }} • {{ $pj->phone ?? '-' }}
                    </div>
                    <div class="text-[11px] text-slate-400">
                        Profil Wajah: {{ $pj->face_embedding ? 'Terdaftar' : 'Belum didaftarkan' }}
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if($pj->is_backup_pj)
                        <form method="POST" action="{{ route('admin.pj-accounts.toggle-backup', $pj) }}">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-xl text-xs font-bold {{ $pj->is_backup_active ? 'bg-slate-200 text-slate-800' : 'bg-sky-600 text-white' }}">
                                {{ $pj->is_backup_active ? 'Nonaktifkan Cadangan' : 'Aktifkan PJ Cadangan' }}
                            </button>
                        </form>
                    @endif

                    @if($pj->isLivenessLocked() || $pj->failed_liveness_attempts > 0)
                        <form method="POST" action="{{ route('admin.pj-accounts.unlock-liveness', $pj) }}">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold">
                                Buka Kunci Liveness
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
