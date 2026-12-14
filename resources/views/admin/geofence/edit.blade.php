@extends('layouts.app')

@section('title', 'Pengaturan Geofencing & Fonnte')
@section('header', 'Geofencing, Liveness & WhatsApp Fonnte')
@section('subheader', 'Konfigurasi titik pusat SPPG Curug Cukanggalih 2, ambang batas liveness, dan target peringatan WhatsApp')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <form method="POST" action="{{ route('admin.geofence.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lokasi Operasional</label>
                <input type="text" name="location_name" value="{{ old('location_name', $setting->location_name) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Latitude Titik Pusat</label>
                    <input id="input-lat" type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $setting->latitude) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Longitude Titik Pusat</label>
                    <input id="input-lng" type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $setting->longitude) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <button type="button" onclick="fillCurrentLocation()"
                    class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                Ambil Koordinat Perangkat Saya Saat Ini
            </button>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Radius Toleransi (Meter)</label>
                    <input type="number" name="radius_meters" value="{{ old('radius_meters', $setting->radius_meters) }}" required min="10"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Batas Akurasi GPS (Meter)</label>
                    <input type="number" name="max_gps_accuracy_meters" value="{{ old('max_gps_accuracy_meters', $setting->max_gps_accuracy_meters) }}" required min="10"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Skor Minimum Liveness</label>
                    <input type="number" step="0.01" min="0.50" max="0.99" name="liveness_threshold" value="{{ old('liveness_threshold', $setting->liveness_threshold) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Durasi Sesi PJ (Menit)</label>
                    <input type="number" name="session_duration_minutes" value="{{ old('session_duration_minutes', $setting->session_duration_minutes) }}" required min="5"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Maks. Gagal Liveness</label>
                    <input type="number" name="max_liveness_failures" value="{{ old('max_liveness_failures', $setting->max_liveness_failures) }}" required min="1"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Durasi Kunci PJ (Menit)</label>
                    <input type="number" name="liveness_lock_minutes" value="{{ old('liveness_lock_minutes', $setting->liveness_lock_minutes) }}" required min="1"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nomor WhatsApp Admin / Koordinator (pisahkan koma jika lebih dari satu)</label>
                <input type="text" name="admin_whatsapp_targets" value="{{ old('admin_whatsapp_targets', $setting->admin_whatsapp_targets) }}"
                       placeholder="081234567890, 081298765432"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                Simpan Pengaturan
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 h-fit">
        <h2 class="font-bold text-slate-900">Status Integrasi Fonnte API</h2>
        <div class="text-xs text-slate-600 space-y-1.5">
            <div>Mode Fonnte: <strong>{{ config('sppg.fonnte.enabled') ? 'AKTIF (Live API)' : 'DRY RUN (Log Lokal)' }}</strong></div>
            <div>Endpoint: <code class="bg-slate-100 px-1 rounded">{{ config('sppg.fonnte.endpoint') }}</code></div>
            <div>Token terkonfigurasi: <strong>{{ config('sppg.fonnte.token') ? 'Ya' : 'Belum diisi di .env' }}</strong></div>
            <div class="pt-2 text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2">
                Catatan: Koordinat dan radius aktif dibaca dari tabel <code>geofence_settings</code> di database. Ubah melalui form di samping agar langsung berlaku (mengubah <code>.env</code> saja hanya berlaku saat seeder awal).
            </div>
        </div>
        <form method="POST" action="{{ route('admin.geofence.test-fonnte') }}">
            @csrf
            <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                Uji Kirim Pesan Alert WhatsApp
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillCurrentLocation() {
    if (!navigator.geolocation) return alert('Geolocation tidak didukung browser.');
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            document.getElementById('input-lat').value = pos.coords.latitude.toFixed(7);
            document.getElementById('input-lng').value = pos.coords.longitude.toFixed(7);
        },
        (err) => alert('Gagal mengambil lokasi: ' + err.message),
        { enableHighAccuracy: true, timeout: 10000 }
    );
}
</script>
@endpush
