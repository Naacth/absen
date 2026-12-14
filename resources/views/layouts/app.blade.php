<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Absensi & Payroll') — SPPG Curug Cukanggalih 2</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">
@php($user = auth()->user())

<div class="min-h-screen flex flex-col lg:flex-row">
    @if($user)
        {{-- Sidebar Desktop / Mobile Header --}}
        <aside class="bg-slate-900 text-slate-100 lg:w-64 lg:min-h-screen flex-shrink-0">
            <div class="px-5 py-4 flex items-center justify-between border-b border-slate-800">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-emerald-400">SPPG Curug Cukanggalih 2</div>
                    <div class="text-base font-bold text-white leading-tight">Absensi & Payroll</div>
                </div>
                <button type="button" onclick="document.getElementById('mobile-nav').classList.toggle('hidden')"
                        class="lg:hidden px-3 py-1.5 rounded-lg bg-slate-800 text-slate-200 text-sm font-medium">
                    Menu
                </button>
            </div>

            <div id="mobile-nav" class="hidden lg:block px-3 py-4 space-y-1">
                <div class="px-3 py-2 mb-3 rounded-xl bg-slate-800/80 border border-slate-700/60">
                    <div class="text-xs text-slate-400">{{ $user->isAdmin() ? 'Super Admin / Koordinator' : 'PJ Divisi' }}</div>
                    <div class="font-semibold text-sm text-white truncate">{{ $user->name }}</div>
                    @if($user->division)
                        <div class="text-xs text-emerald-400 mt-0.5">{{ $user->division->name }} ({{ $user->division->code }})</div>
                    @endif
                </div>

                @if($user->isAdmin())
                    @php($adminLinks = [
                        ['route' => 'admin.dashboard', 'label' => 'Ringkasan SPPG'],
                        ['route' => 'admin.attendances.index', 'label' => 'Monitoring Absensi'],
                        ['route' => 'admin.payroll.index', 'label' => 'Rekap & Payroll'],
                        ['route' => 'admin.divisions.index', 'label' => 'Master Divisi'],
                        ['route' => 'admin.members.index', 'label' => 'Master Relawan'],
                        ['route' => 'admin.pj-accounts.index', 'label' => 'Akun PJ Divisi'],
                        ['route' => 'admin.shifts.index', 'label' => 'Aturan Shift'],
                        ['route' => 'admin.geofence.edit', 'label' => 'Geofence & Fonnte'],
                        ['route' => 'admin.audit-logs.index', 'label' => 'Audit Log & WA'],
                    ])
                    @foreach($adminLinks as $link)
                        <a href="{{ route($link['route']) }}"
                           class="block px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs($link['route'].'*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                @else
                    <a href="{{ route('pj.dashboard') }}"
                       class="block px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('pj.dashboard') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        Absensi Divisi Hari Ini
                    </a>
                    <a href="{{ route('pj.history') }}"
                       class="block px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('pj.history') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        Riwayat Absensi Divisi
                    </a>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="pt-4 mt-4 border-t border-slate-800">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2.5 rounded-xl text-sm font-medium text-rose-300 hover:bg-rose-950/60 hover:text-rose-200 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>
    @endif

    <main class="flex-1 min-w-0">
        @if($user)
            <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex items-center justify-between">
                <div>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900">@yield('header', 'Dashboard')</h1>
                    <p class="text-xs text-slate-500">@yield('subheader', 'Unit Operasional SPPG Curug Cukanggalih 2 — Zona Waktu WIB')</p>
                </div>
                <div class="hidden sm:flex items-center gap-2 text-xs font-medium bg-slate-100 text-slate-700 px-3 py-1.5 rounded-full">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Server: {{ now()->format('d M Y, H:i') }} WIB</span>
                </div>
            </header>
        @endif

        <div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-5">
            @if(session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('info'))
                <div class="rounded-xl bg-sky-50 border border-sky-200 text-sky-800 px-4 py-3 text-sm font-medium">
                    {{ session('info') }}
                </div>
            @endif
            @if($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                    <div class="font-semibold mb-1">Terjadi kesalahan input:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

{{-- Global Lightbox Modal for Watermarked Proof Photos --}}
<div id="photo-lightbox" class="fixed inset-0 z-50 hidden bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-4" onclick="closePhotoLightbox()">
    <div class="relative max-w-3xl w-full bg-slate-900 rounded-2xl overflow-hidden border border-slate-700 shadow-2xl" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between px-4 py-3 border-b border-slate-800 text-white">
            <span id="lightbox-title" class="text-sm font-semibold">Bukti Foto Ber-Watermark</span>
            <button type="button" onclick="closePhotoLightbox()" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs">Tutup</button>
        </div>
        <div class="bg-black flex items-center justify-center max-h-[80vh] overflow-auto">
            <img id="lightbox-img" src="" alt="Bukti Foto" class="max-w-full max-h-[78vh] object-contain">
        </div>
    </div>
</div>

<script>
    window.openPhotoLightbox = function(url, title = 'Bukti Foto Ber-Watermark') {
        document.getElementById('lightbox-img').src = url;
        document.getElementById('lightbox-title').textContent = title;
        document.getElementById('photo-lightbox').classList.remove('hidden');
    };
    window.closePhotoLightbox = function() {
        document.getElementById('photo-lightbox').classList.add('hidden');
        document.getElementById('lightbox-img').src = '';
    };
</script>
@stack('scripts')
</body>
</html>
