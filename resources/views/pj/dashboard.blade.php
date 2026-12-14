@extends('layouts.app')

@section('title', 'Absensi Divisi — PJ')
@section('header', 'Absensi Divisi: '.$pj->division->name)
@section('subheader', 'Delegated Attendance • '.now()->translatedFormat('l, d F Y'))

@section('content')
<div class="space-y-5">
    {{-- Top Progress & Shift Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex-1">
                <div class="flex items-center justify-between text-sm mb-1.5">
                    <span class="font-semibold text-slate-700">Progres Absensi Divisi ({{ $pj->division->code }})</span>
                    <span id="progress-counter" class="font-bold text-emerald-700">{{ $recordedCount }} / {{ $totalMembers }} Anggota Sudah Diabsen</span>
                </div>
                @php($pct = $totalMembers > 0 ? round(($recordedCount / $totalMembers) * 100) : 0)
                <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                    <div id="progress-bar" class="h-full bg-emerald-500 transition-all duration-300" style="width: {{ $pct }}%"></div>
                </div>
            </div>

            <form method="GET" action="{{ route('pj.dashboard') }}" class="sm:w-72">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Jadwal / Shift Aktif</label>
                <select name="shift_id" onchange="this.form.submit()"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium bg-white focus:border-emerald-500 outline-none">
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->id }}" @selected($selectedShift && $selectedShift->id === $shift->id)>
                            {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- Step 1 & 2: Geofencing + Vermuk PJ Card --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Langkah Wajib PJ Divisi</div>
                <h2 class="text-base sm:text-lg font-bold text-slate-900">1. Validasi Lokasi SPPG & 2. Vermuk Liveness (Skor ≥ {{ number_format($geofence->liveness_threshold, 2) }})</h2>
            </div>

            <div id="session-status-badge" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold {{ $activeSession ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                @if($activeSession)
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Sesi Valid s/d {{ $activeSession->expires_at->format('H:i:s') }} WIB (Jarak {{ number_format($activeSession->distance_meters, 1) }} m)</span>
                @else
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <span>Sesi Belum Terverifikasi</span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-4">
            {{-- GPS Box --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-bold text-slate-800">Lokasi GPS Perangkat</span>
                    <button type="button" onclick="refreshGps()"
                            class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">
                        Perbarui GPS
                    </button>
                </div>
                <div id="gps-info" class="text-xs text-slate-600 space-y-1">
                    <div>Menunggu pembacaan koordinat GPS perangkat...</div>
                </div>
                <div class="text-[11px] text-slate-400">
                    Titik Pusat: {{ $geofence->location_name }} ({{ $geofence->latitude }}, {{ $geofence->longitude }}) • Radius Maks: {{ $geofence->radius_meters }} m
                </div>
            </div>

            {{-- Vermuk Box --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-bold text-slate-800">Verifikasi Wajah PJ (Vermuk)</span>
                    @if($pj->isLivenessLocked())
                        <span class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-700 text-xs font-bold">
                            TERKUNCI s/d {{ $pj->liveness_locked_until->format('H:i') }} WIB
                        </span>
                    @endif
                </div>

                <div id="liveness-feedback" class="text-xs text-slate-600">
                    @if($activeSession)
                        Sesi verifikasi Anda aktif (Skor Liveness: <strong>{{ number_format($activeSession->liveness_score, 2) }}</strong>). Anda dapat langsung mencatat kehadiran anggota di bawah atau melakukan verifikasi ulang kapan saja.
                    @else
                        Klik tombol di bawah untuk membuka kamera depan dan melakukan pemindaian wajah & liveness.
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="btn-open-liveness" onclick="openLivenessModal()"
                            @disabled($pj->isLivenessLocked() || ! $selectedShift)
                            class="flex-1 min-w-[180px] py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 text-white text-sm font-bold transition shadow-sm">
                        {{ $activeSession ? 'Verifikasi Ulang Wajah PJ' : 'Mulai Verifikasi Lokasi & Wajah PJ' }}
                    </button>
                    @if(empty($pj->face_embedding))
                        <button type="button" onclick="openLivenessModal(true)"
                                class="py-2.5 px-3 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold">
                            Daftarkan Profil Wajah
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Step 3: Daftar Anggota Divisi --}}
    <div id="member-list-section" class="space-y-3 {{ $activeSession ? '' : 'opacity-60' }}">
        <div class="flex items-center justify-between">
            <h2 class="text-base sm:text-lg font-bold text-slate-900">
                Daftar Relawan Aktif ({{ $totalMembers }} Orang)
            </h2>
            @if(! $activeSession)
                <span class="text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full">
                    Selesaikan Vermuk & Geofencing untuk membuka absensi
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            @forelse($members as $member)
                @php($att = $attendances->get($member->id))
                <div id="member-card-{{ $member->id }}"
                     class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3"
                     data-recorded="{{ $att ? '1' : '0' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-bold text-slate-900 text-base">{{ $member->full_name }}</div>
                            <div class="text-xs text-slate-500">NIK: {{ $member->nik }} • {{ $member->position ?? 'Relawan' }}</div>
                        </div>
                        <span id="badge-{{ $member->id }}" class="px-2.5 py-1 rounded-full text-xs font-bold uppercase
                            @if(!$att) bg-slate-100 text-slate-500
                            @elseif($att->status === 'hadir') bg-emerald-100 text-emerald-700
                            @elseif($att->status === 'terlambat') bg-amber-100 text-amber-800
                            @elseif($att->status === 'izin') bg-sky-100 text-sky-700
                            @elseif($att->status === 'sakit') bg-purple-100 text-purple-700
                            @else bg-rose-100 text-rose-700 @endif">
                            {{ $att ? strtoupper($att->status) : 'BELUM DIABSEN' }}
                        </span>
                    </div>

                    <div id="meta-{{ $member->id }}" class="text-xs text-slate-600 space-y-1">
                        @if($att)
                            <div>
                                @if($att->check_in_at)
                                    Masuk: <strong>{{ $att->check_in_at->format('H:i') }} WIB</strong>
                                    @if($att->late_minutes > 0)
                                        <span class="text-amber-700">(Telat {{ $att->late_minutes }} mnt)</span>
                                    @endif
                                @endif
                                @if($att->check_out_at)
                                    • Pulang: <strong>{{ $att->check_out_at->format('H:i') }} WIB</strong>
                                @endif
                            </div>
                            @if($att->notes)
                                <div class="text-slate-500 italic">Catatan: {{ $att->notes }}</div>
                            @endif
                        @else
                            <div class="text-slate-400">Pilih status kehadiran di bawah.</div>
                        @endif
                    </div>

                    {{-- Action Buttons --}}
                    <div class="grid grid-cols-5 gap-1.5">
                        <button type="button" onclick="startPhotoAttendance({{ $member->id }}, '{{ e($member->full_name) }}', 'hadir')"
                                class="att-btn py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                            Hadir
                        </button>
                        <button type="button" onclick="startPhotoAttendance({{ $member->id }}, '{{ e($member->full_name) }}', 'terlambat')"
                                class="att-btn py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition">
                            Telat
                        </button>
                        <button type="button" onclick="submitNoteAttendance({{ $member->id }}, '{{ e($member->full_name) }}', 'izin')"
                                class="att-btn py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition">
                            Izin
                        </button>
                        <button type="button" onclick="submitNoteAttendance({{ $member->id }}, '{{ e($member->full_name) }}', 'sakit')"
                                class="att-btn py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold transition">
                            Sakit
                        </button>
                        <button type="button" onclick="submitSimpleAttendance({{ $member->id }}, '{{ e($member->full_name) }}', 'alpha')"
                                class="att-btn py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition">
                            Alpha
                        </button>
                    </div>

                    {{-- Photo Proof & Check-Out Bar --}}
                    <div id="proof-bar-{{ $member->id }}" class="flex flex-wrap items-center justify-between gap-2 pt-1 {{ $att ? '' : 'hidden' }}">
                        <div class="flex items-center gap-2">
                            @if($att && $att->photo_watermark_path)
                                <button type="button"
                                        onclick="openPhotoLightbox('{{ route('attendance.photo', ['attendance' => $att->id, 'type' => 'checkin']) }}', 'Bukti Check-In: {{ e($member->full_name) }}')"
                                        class="text-xs font-semibold text-emerald-700 hover:underline">
                                    Lihat Foto Masuk
                                </button>
                            @endif
                            @if($att && $att->checkout_photo_watermark_path)
                                <button type="button"
                                        onclick="openPhotoLightbox('{{ route('attendance.photo', ['attendance' => $att->id, 'type' => 'checkout']) }}', 'Bukti Check-Out: {{ e($member->full_name) }}')"
                                        class="text-xs font-semibold text-sky-700 hover:underline">
                                    Lihat Foto Pulang
                                </button>
                            @endif
                        </div>

                        @if($att && in_array($att->status, ['hadir', 'terlambat']) && !$att->check_out_at)
                            <button type="button"
                                    onclick="startCheckoutPhoto({{ $att->id }}, {{ $member->id }}, '{{ e($member->full_name) }}')"
                                    class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                                Check-Out (+ Foto)
                            </button>
                        @endif
                    </div>

                    <div id="upload-status-{{ $member->id }}" class="hidden text-xs font-semibold"></div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada relawan aktif pada divisi ini. Hubungi Admin SPPG untuk menambahkan data relawan.
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Modal: Liveness & Vermuk PJ (Kamera Depan) --}}
<div id="liveness-modal" class="fixed inset-0 z-50 hidden bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
        <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <div class="text-xs text-emerald-400 font-semibold uppercase">Vermuk Biometrik PJ</div>
                <h3 id="liveness-modal-title" class="font-bold text-base">Pemindaian Wajah & Liveness</h3>
            </div>
            <button type="button" onclick="closeLivenessModal()" class="text-xs px-2.5 py-1 rounded-lg bg-slate-800">Tutup</button>
        </div>
        <div class="p-4 space-y-3">
            <div class="relative rounded-xl overflow-hidden bg-black aspect-[4/3]">
                <video id="liveness-video" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1]"></video>
                <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                    <div class="w-44 h-56 rounded-full border-2 border-dashed border-emerald-400/90"></div>
                </div>
                <div id="liveness-hud" class="absolute bottom-2 inset-x-2 bg-slate-950/75 text-white text-xs px-3 py-2 rounded-lg text-center">
                    Posisikan wajah di dalam oval, lalu klik Mulai Scan.
                </div>
            </div>
            <div id="liveness-error" class="hidden rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 text-xs font-medium"></div>
            <button type="button" id="btn-run-liveness" onclick="runLivenessChallenge()"
                    class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition">
                Mulai Scan Liveness (2.5 Detik)
            </button>
        </div>
    </div>
</div>

{{-- Modal: Live Camera Capture Anggota (Tanpa Galeri) --}}
<div id="member-camera-modal" class="fixed inset-0 z-50 hidden bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
        <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <div class="text-xs text-emerald-400 font-semibold uppercase">Live Camera Capture (Tanpa Galeri)</div>
                <h3 id="member-cam-title" class="font-bold text-base">Foto Bukti Relawan</h3>
            </div>
            <button type="button" onclick="closeMemberCameraModal()" class="text-xs px-2.5 py-1 rounded-lg bg-slate-800">Batal</button>
        </div>
        <div class="p-4 space-y-3">
            <div class="relative rounded-xl overflow-hidden bg-black aspect-[4/3]">
                <video id="member-video" autoplay playsinline muted class="w-full h-full object-cover"></video>
                <img id="member-preview" class="hidden w-full h-full object-cover" alt="Preview">
            </div>

            {{-- Fallback native live camera ONLY (capture="environment") if getUserMedia unavailable --}}
            <div id="fallback-capture-box" class="hidden text-center space-y-2">
                <p class="text-xs text-amber-700 bg-amber-50 p-2 rounded-lg">
                    Akses WebRTC kamera langsung diblokir browser (butuh HTTPS). Gunakan tombol kamera langsung perangkat:
                </p>
                <input id="native-camera-input" type="file" accept="image/*" capture="environment"
                       onchange="handleNativeCameraFile(this)"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-emerald-600 file:text-white file:font-semibold">
            </div>

            <div id="member-cam-error" class="hidden rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 text-xs"></div>

            <div class="flex gap-2">
                <button type="button" id="btn-snap-member" onclick="snapMemberPhoto()"
                        class="flex-1 py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm">
                    Ambil Foto
                </button>
                <button type="button" id="btn-retake-member" onclick="retakeMemberPhoto()"
                        class="hidden px-4 py-3 rounded-xl border border-slate-300 text-slate-700 font-semibold text-sm">
                    Ulangi
                </button>
                <button type="button" id="btn-submit-member" onclick="submitCapturedMemberPhoto()"
                        class="hidden flex-1 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm">
                    Simpan & Watermark
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const SPPG_LAT = {{ (float) $geofence->latitude }};
const SPPG_LNG = {{ (float) $geofence->longitude }};
const SPPG_RADIUS = {{ (int) $geofence->radius_meters }};
const ACTIVE_SHIFT_ID = {{ $selectedShift ? $selectedShift->id : 'null' }};
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
const TOTAL_MEMBERS = {{ $totalMembers }};

let currentCoords = { latitude: null, longitude: null, accuracy: null, distance: null };
let hasActiveSession = {{ $activeSession ? 'true' : 'false' }};
let livenessStream = null;
let enrollMode = false;
let memberStream = null;
let capturedDataUrl = null;
let pendingAction = null; // { mode: 'checkin'|'checkout', memberId, attendanceId, memberName, status }

function haversineMeters(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const toRad = d => (d * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * (Math.sin(dLon / 2) ** 2);
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)) * 100) / 100;
}

function refreshGps() {
    const box = document.getElementById('gps-info');
    if (!navigator.geolocation) {
        box.innerHTML = '<span class="text-rose-600 font-semibold">Browser tidak mendukung Geolocation API.</span>';
        return;
    }
    box.innerHTML = '<span class="text-slate-500">Mengambil koordinat GPS presisi tinggi...</span>';
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const { latitude, longitude, accuracy } = pos.coords;
            const dist = haversineMeters(latitude, longitude, SPPG_LAT, SPPG_LNG);
            currentCoords = { latitude, longitude, accuracy, distance: dist };
            const inRange = dist <= SPPG_RADIUS;
            box.innerHTML = `
                <div>Koordinat: <strong>${latitude.toFixed(6)}, ${longitude.toFixed(6)}</strong></div>
                <div>Akurasi GPS: <strong>${Math.round(accuracy)} meter</strong></div>
                <div>Jarak ke SPPG: <strong class="${inRange ? 'text-emerald-700' : 'text-rose-600'}">${dist.toFixed(1)} meter</strong>
                    (${inRange ? 'Di Dalam Radius' : 'Di Luar Radius!'})
                </div>
            `;
        },
        (err) => {
            box.innerHTML = `<span class="text-rose-600 font-semibold">Gagal membaca GPS (${err.message}). Aktifkan izin lokasi browser.</span>`;
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
}

refreshGps();

async function openLivenessModal(isEnroll = false) {
    enrollMode = isEnroll;
    document.getElementById('liveness-modal-title').textContent = isEnroll
        ? 'Daftarkan Profil Wajah PJ'
        : 'Pemindaian Wajah & Liveness PJ';
    document.getElementById('liveness-error').classList.add('hidden');
    document.getElementById('liveness-modal').classList.remove('hidden');

    try {
        livenessStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 } }, audio: false });
        document.getElementById('liveness-video').srcObject = livenessStream;
    } catch (e) {
        const errBox = document.getElementById('liveness-error');
        errBox.textContent = 'Kamera depan tidak dapat dibuka: ' + e.message + '. Pastikan izin kamera aktif dan akses melalui HTTPS / localhost.';
        errBox.classList.remove('hidden');
    }
}

function closeLivenessModal() {
    document.getElementById('liveness-modal').classList.add('hidden');
    if (livenessStream) {
        livenessStream.getTracks().forEach(t => t.stop());
        livenessStream = null;
    }
}

function extractFrameMetrics(video) {
    const c = document.createElement('canvas');
    c.width = 160;
    c.height = 120;
    const ctx = c.getContext('2d');
    ctx.drawImage(video, 0, 0, c.width, c.height);
    const data = ctx.getImageData(0, 0, c.width, c.height).data;

    let lumSum = 0;
    const grid = new Array(64).fill(0);
    const counts = new Array(64).fill(0);

    for (let y = 0; y < c.height; y++) {
        for (let x = 0; x < c.width; x++) {
            const idx = (y * c.width + x) * 4;
            const lum = (0.299 * data[idx] + 0.587 * data[idx + 1] + 0.114 * data[idx + 2]) / 255;
            lumSum += lum;
            const gx = Math.min(7, Math.floor((x / c.width) * 8));
            const gy = Math.min(7, Math.floor((y / c.height) * 8));
            const gIdx = gy * 8 + gx;
            grid[gIdx] += lum;
            counts[gIdx]++;
        }
    }

    const descriptor = grid.map((v, i) => Number((v / Math.max(1, counts[i])).toFixed(4)));
    return { avgBrightness: lumSum / (c.width * c.height), pixels: data, descriptor };
}

async function runLivenessChallenge() {
    const video = document.getElementById('liveness-video');
    const hud = document.getElementById('liveness-hud');
    const errBox = document.getElementById('liveness-error');
    const btn = document.getElementById('btn-run-liveness');
    errBox.classList.add('hidden');

    if (!livenessStream || video.readyState < 2) {
        errBox.textContent = 'Stream kamera belum siap.';
        errBox.classList.remove('hidden');
        return;
    }

    if (!enrollMode && (currentCoords.latitude === null || currentCoords.longitude === null)) {
        errBox.textContent = 'Koordinat GPS belum tersedia. Tutup modal & klik Perbarui GPS.';
        errBox.classList.remove('hidden');
        return;
    }

    btn.disabled = true;
    hud.textContent = 'Tahan sebentar... kedipkan mata atau gerakkan kepala sedikit.';

    const frameA = extractFrameMetrics(video);
    await new Promise(r => setTimeout(r, 900));
    hud.textContent = 'Menganalisis gerakan alami wajah...';
    await new Promise(r => setTimeout(r, 1200));
    const frameB = extractFrameMetrics(video);

    // Compute motion variance between two live frames (prevents static photo spoofing)
    let diffSum = 0;
    for (let i = 0; i < frameA.pixels.length; i += 16) {
        diffSum += Math.abs(frameA.pixels[i] - frameB.pixels[i]) / 255;
    }
    const meanDiff = diffSum / (frameA.pixels.length / 16);
    const motionScore = Math.min(1, Math.max(0.25, meanDiff * 14));
    const brightnessScore = frameB.avgBrightness > 0.14 && frameB.avgBrightness < 0.90 ? 0.95 : 0.45;
    const livenessScore = Number(Math.min(0.98, (motionScore * 0.55) + (brightnessScore * 0.45)).toFixed(2));

    // Capture full selfie frame
    const cap = document.createElement('canvas');
    cap.width = Math.min(640, video.videoWidth || 640);
    cap.height = Math.round(cap.width * ((video.videoHeight || 480) / (video.videoWidth || 640)));
    cap.getContext('2d').drawImage(video, 0, 0, cap.width, cap.height);
    const selfieImage = cap.toDataURL('image/jpeg', 0.85);

    try {
        if (enrollMode) {
            const res = await fetch('{{ route('pj.enroll-face') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: JSON.stringify({ face_embedding: frameB.descriptor }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal mendaftarkan wajah.');
            closeLivenessModal();
            alert(data.message);
            location.reload();
            return;
        }

        const res = await fetch('{{ route('pj.verify-session') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: JSON.stringify({
                shift_id: ACTIVE_SHIFT_ID,
                latitude: currentCoords.latitude,
                longitude: currentCoords.longitude,
                gps_accuracy_meters: currentCoords.accuracy,
                liveness_score: livenessScore,
                selfie_image: selfieImage,
                face_embedding: frameB.descriptor,
                challenge_metrics: {
                    motion_score: Number(motionScore.toFixed(2)),
                    brightness_score: Number(brightnessScore.toFixed(2)),
                    challenge_passed: meanDiff > 0.012,
                },
            }),
        });

        const data = await res.json();
        if (!res.ok) {
            errBox.textContent = data.message || 'Verifikasi gagal.';
            errBox.classList.remove('hidden');
            if (data.locked) {
                setTimeout(() => location.reload(), 1500);
            }
            return;
        }

        hasActiveSession = true;
        closeLivenessModal();
        document.getElementById('member-list-section').classList.remove('opacity-60');
        document.getElementById('session-status-badge').className = 'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
        document.getElementById('session-status-badge').innerHTML = `<span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span><span>Sesi Valid s/d ${data.session.expires_at_label} (Jarak ${data.session.distance_meters} m)</span>`;
        document.getElementById('liveness-feedback').innerHTML = data.message;
    } catch (e) {
        errBox.textContent = e.message;
        errBox.classList.remove('hidden');
    } finally {
        btn.disabled = false;
    }
}

async function startPhotoAttendance(memberId, memberName, status) {
    if (!hasActiveSession) {
        alert('Lakukan verifikasi Lokasi & Wajah PJ terlebih dahulu.');
        return;
    }
    pendingAction = { mode: 'checkin', memberId, memberName, status };
    await openMemberCameraModal(`Foto ${status.toUpperCase()}: ${memberName}`);
}

async function startCheckoutPhoto(attendanceId, memberId, memberName) {
    if (!hasActiveSession) {
        alert('Sesi verifikasi PJ belum aktif. Lakukan verifikasi lokasi & wajah terlebih dahulu.');
        return;
    }
    pendingAction = { mode: 'checkout', attendanceId, memberId, memberName };
    await openMemberCameraModal(`Foto CHECK-OUT: ${memberName}`);
}

async function openMemberCameraModal(title) {
    capturedDataUrl = null;
    document.getElementById('member-cam-title').textContent = title;
    document.getElementById('member-cam-error').classList.add('hidden');
    document.getElementById('member-video').classList.remove('hidden');
    document.getElementById('member-preview').classList.add('hidden');
    document.getElementById('btn-snap-member').classList.remove('hidden');
    document.getElementById('btn-retake-member').classList.add('hidden');
    document.getElementById('btn-submit-member').classList.add('hidden');
    document.getElementById('fallback-capture-box').classList.add('hidden');
    document.getElementById('member-camera-modal').classList.remove('hidden');

    try {
        memberStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1280 } }, audio: false });
        document.getElementById('member-video').srcObject = memberStream;
    } catch (e) {
        document.getElementById('member-video').classList.add('hidden');
        document.getElementById('btn-snap-member').classList.add('hidden');
        document.getElementById('fallback-capture-box').classList.remove('hidden');
    }
}

function closeMemberCameraModal() {
    document.getElementById('member-camera-modal').classList.add('hidden');
    if (memberStream) {
        memberStream.getTracks().forEach(t => t.stop());
        memberStream = null;
    }
}

function compressCanvasToDataUrl(imgSource, srcW, srcH) {
    const maxW = 1280;
    const scale = srcW > maxW ? (maxW / srcW) : 1;
    const c = document.createElement('canvas');
    c.width = Math.round(srcW * scale);
    c.height = Math.round(srcH * scale);
    c.getContext('2d').drawImage(imgSource, 0, 0, c.width, c.height);
    return c.toDataURL('image/jpeg', 0.82);
}

function snapMemberPhoto() {
    const video = document.getElementById('member-video');
    capturedDataUrl = compressCanvasToDataUrl(video, video.videoWidth || 1280, video.videoHeight || 960);
    showMemberPreview(capturedDataUrl);
}

function handleNativeCameraFile(input) {
    const file = input.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
        const img = new Image();
        img.onload = () => {
            capturedDataUrl = compressCanvasToDataUrl(img, img.width, img.height);
            showMemberPreview(capturedDataUrl);
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
}

function showMemberPreview(dataUrl) {
    const preview = document.getElementById('member-preview');
    preview.src = dataUrl;
    preview.classList.remove('hidden');
    document.getElementById('member-video').classList.add('hidden');
    document.getElementById('btn-snap-member').classList.add('hidden');
    document.getElementById('btn-retake-member').classList.remove('hidden');
    document.getElementById('btn-submit-member').classList.remove('hidden');
}

function retakeMemberPhoto() {
    capturedDataUrl = null;
    document.getElementById('member-preview').classList.add('hidden');
    document.getElementById('btn-retake-member').classList.add('hidden');
    document.getElementById('btn-submit-member').classList.add('hidden');
    if (memberStream) {
        document.getElementById('member-video').classList.remove('hidden');
        document.getElementById('btn-snap-member').classList.remove('hidden');
    }
}

async function submitCapturedMemberPhoto() {
    if (!capturedDataUrl || !pendingAction) return;
    const btn = document.getElementById('btn-submit-member');
    const errBox = document.getElementById('member-cam-error');
    btn.disabled = true;
    btn.textContent = 'Mengunggah & Watermark...';
    errBox.classList.add('hidden');

    try {
        if (pendingAction.mode === 'checkin') {
            await sendAttendanceRequest(pendingAction.memberId, pendingAction.status, '', capturedDataUrl);
        } else {
            await sendCheckoutRequest(pendingAction.attendanceId, pendingAction.memberId, pendingAction.memberName, capturedDataUrl);
        }
        closeMemberCameraModal();
    } catch (e) {
        errBox.textContent = e.message;
        errBox.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Simpan & Watermark';
    }
}

async function submitNoteAttendance(memberId, memberName, status) {
    if (!hasActiveSession) {
        alert('Lakukan verifikasi Lokasi & Wajah PJ terlebih dahulu.');
        return;
    }
    const notes = prompt(`Masukkan keterangan singkat untuk ${memberName} (${status.toUpperCase()}):`, '');
    if (notes === null) return;
    await sendAttendanceRequest(memberId, status, notes, null);
}

async function submitSimpleAttendance(memberId, memberName, status) {
    if (!hasActiveSession) {
        alert('Lakukan verifikasi Lokasi & Wajah PJ terlebih dahulu.');
        return;
    }
    if (!confirm(`Tandai ${memberName} sebagai ${status.toUpperCase()}?`)) return;
    await sendAttendanceRequest(memberId, status, '', null);
}

async function sendAttendanceRequest(memberId, status, notes, photoBase64) {
    const statusBox = document.getElementById(`upload-status-${memberId}`);
    statusBox.className = 'text-xs font-semibold text-sky-700';
    statusBox.textContent = 'Menyimpan absensi ke server...';
    statusBox.classList.remove('hidden');

    const res = await fetch('{{ route('pj.attendances.store') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        body: JSON.stringify({
            member_id: memberId,
            shift_id: ACTIVE_SHIFT_ID,
            status,
            notes,
            photo_base64: photoBase64,
            latitude: currentCoords.latitude,
            longitude: currentCoords.longitude,
            gps_accuracy_meters: currentCoords.accuracy,
        }),
    });

    const data = await res.json();
    if (!res.ok) {
        statusBox.className = 'text-xs font-semibold text-rose-700';
        statusBox.textContent = data.message || 'Gagal menyimpan absensi.';
        throw new Error(data.message || 'Gagal menyimpan absensi.');
    }

    updateMemberCardUi(memberId, data.attendance);
    statusBox.className = 'text-xs font-semibold text-emerald-700';
    statusBox.textContent = data.message;
}

async function sendCheckoutRequest(attendanceId, memberId, memberName, photoBase64) {
    const res = await fetch(`{{ url('/pj/attendances') }}/${attendanceId}/checkout`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        body: JSON.stringify({
            photo_base64: photoBase64,
            latitude: currentCoords.latitude,
            longitude: currentCoords.longitude,
            gps_accuracy_meters: currentCoords.accuracy,
        }),
    });

    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Gagal Check-Out.');

    const statusBox = document.getElementById(`upload-status-${memberId}`);
    statusBox.className = 'text-xs font-semibold text-emerald-700';
    statusBox.textContent = data.message;
    statusBox.classList.remove('hidden');
    location.reload();
}

function updateMemberCardUi(memberId, att) {
    const card = document.getElementById(`member-card-${memberId}`);
    card.dataset.recorded = '1';

    const badge = document.getElementById(`badge-${memberId}`);
    const badgeStyles = {
        hadir: 'bg-emerald-100 text-emerald-700',
        terlambat: 'bg-amber-100 text-amber-800',
        izin: 'bg-sky-100 text-sky-700',
        sakit: 'bg-purple-100 text-purple-700',
        alpha: 'bg-rose-100 text-rose-700',
    };
    badge.className = `px-2.5 py-1 rounded-full text-xs font-bold uppercase ${badgeStyles[att.status] || 'bg-slate-100 text-slate-700'}`;
    badge.textContent = att.status.toUpperCase();

    const meta = document.getElementById(`meta-${memberId}`);
    let html = '';
    if (att.check_in_label) {
        html += `<div>Masuk: <strong>${att.check_in_label}</strong>` + (att.late_minutes > 0 ? ` <span class="text-amber-700">(Telat ${att.late_minutes} mnt)</span>` : '') + '</div>';
    }
    if (att.notes) {
        html += `<div class="text-slate-500 italic">Catatan: ${att.notes}</div>`;
    }
    meta.innerHTML = html || '<div>Status tersimpan.</div>';

    const proofBar = document.getElementById(`proof-bar-${memberId}`);
    proofBar.classList.remove('hidden');
    let barHtml = '<div class="flex items-center gap-2">';
    if (att.photo_url) {
        barHtml += `<button type="button" onclick="openPhotoLightbox('${att.photo_url}', 'Bukti Masuk')" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat Foto Masuk</button>`;
    }
    barHtml += '</div>';
    if ((att.status === 'hadir' || att.status === 'terlambat') && !att.check_out_label) {
        barHtml += `<button type="button" onclick="startCheckoutPhoto(${att.id}, ${memberId}, 'Anggota')" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">Check-Out (+ Foto)</button>`;
    }
    proofBar.innerHTML = barHtml;

    const recordedNow = document.querySelectorAll('[data-recorded="1"]').length;
    document.getElementById('progress-counter').textContent = `${recordedNow} / ${TOTAL_MEMBERS} Anggota Sudah Diabsen`;
    const pct = TOTAL_MEMBERS > 0 ? Math.round((recordedNow / TOTAL_MEMBERS) * 100) : 0;
    document.getElementById('progress-bar').style.width = `${pct}%`;
}
</script>
@endpush
