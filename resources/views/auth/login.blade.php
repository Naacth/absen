@extends('layouts.app')

@section('title', 'Login Sistem Absensi')

@section('content')
<div class="min-h-[85vh] flex items-center justify-center py-8">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="bg-slate-900 px-6 py-6 text-white">
            <div class="text-xs font-semibold uppercase tracking-wider text-emerald-400">SPPG Curug Cukanggalih 2</div>
            <h1 class="text-2xl font-bold mt-1">Sistem Absensi & Payroll</h1>
            <p class="text-xs text-slate-300 mt-1">Model Delegated Attendance Berbasis PJ Divisi</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="p-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email Akun (Admin / PJ Divisi)</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="contoh: pj.cook@sppg-curug.id"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
                <input id="password" type="password" name="password" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Ingat sesi saya</span>
            </label>

            <button type="submit"
                    class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm shadow-sm transition">
                Masuk ke Sistem
            </button>

            @if(config('app.debug'))
                <div class="mt-4 pt-4 border-t border-slate-100 text-xs text-slate-500 space-y-1">
                    <div class="font-semibold text-slate-700">Akun Demo Seeder (Password: <code class="bg-slate-100 px-1 rounded">password</code>):</div>
                    <div>• Admin SPPG: <code class="bg-slate-100 px-1 rounded">admin@sppg-curug.id</code></div>
                    <div>• PJ Masak: <code class="bg-slate-100 px-1 rounded">pj.cook@sppg-curug.id</code></div>
                    <div>• PJ Persiapan: <code class="bg-slate-100 px-1 rounded">pj.prep@sppg-curug.id</code></div>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
