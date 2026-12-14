@extends('layouts.app')

@section('title', 'Master Relawan')
@section('header', 'Master Data Relawan / Anggota')
@section('subheader', 'Relawan tidak memerlukan akun login; absensi dicatat oleh PJ Divisi masing-masing')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="font-bold text-slate-900 mb-4">Tambah Relawan Baru</h2>
        <form method="POST" action="{{ route('admin.members.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Divisi</label>
                <select name="division_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}">{{ $div->name }} ({{ $div->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">NIK (16 Digit)</label>
                <input type="text" name="nik" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="full_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Posisi / Tugas</label>
                    <input type="text" name="position" placeholder="mis. Juru Masak" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">No. HP / WA</label>
                    <input type="text" name="phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tarif Khusus (Opsional)</label>
                    <input type="number" name="custom_rate" min="0" placeholder="Ikuti divisi" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                Tambah Relawan
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / NIK / posisi..."
                   class="flex-1 min-w-[180px] rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <select name="division_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Divisi</option>
                @foreach($divisions as $div)
                    <option value="{{ $div->id }}" @selected((string)$divisionId === (string)$div->id)>{{ $div->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold">Cari</button>
        </form>

        <div class="space-y-2.5">
            @foreach($members as $m)
                <form method="POST" action="{{ route('admin.members.update', $m) }}"
                      class="rounded-xl border border-slate-200 p-3 space-y-2 bg-slate-50/50">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                        <input type="text" name="full_name" value="{{ $m->full_name }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold">
                        <input type="text" name="nik" value="{{ $m->nik }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <select name="division_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}" @selected($m->division_id === $div->id)>{{ $div->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="position" value="{{ $m->position }}" placeholder="Posisi" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 items-center">
                        <input type="number" name="custom_rate" value="{{ $m->custom_rate ? (int)$m->custom_rate : '' }}" placeholder="Tarif khusus (opsional)" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <input type="text" name="phone" value="{{ $m->phone }}" placeholder="No. WA" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                            <option value="active" @selected($m->status === 'active')>Aktif</option>
                            <option value="inactive" @selected($m->status === 'inactive')>Nonaktif</option>
                        </select>
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                            Simpan
                        </button>
                    </div>
                </form>
            @endforeach
        </div>

        {{ $members->links() }}
    </div>
</div>
@endsection
