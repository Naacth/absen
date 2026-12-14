<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeofenceSetting;
use App\Services\AuditLoggerService;
use App\Services\FonnteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GeofenceSettingController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
        private readonly FonnteService $fonnte,
    ) {}

    public function edit(): View
    {
        $setting = GeofenceSetting::current();

        return view('admin.geofence.edit', compact('setting'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_name' => ['required', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'max_gps_accuracy_meters' => ['required', 'integer', 'min:10', 'max:2000'],
            'liveness_threshold' => ['required', 'numeric', 'min:0.50', 'max:0.99'],
            'session_duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'max_liveness_failures' => ['required', 'integer', 'min:1', 'max:10'],
            'liveness_lock_minutes' => ['required', 'integer', 'min:1', 'max:240'],
            'admin_whatsapp_targets' => ['nullable', 'string', 'max:500'],
        ]);

        $setting = GeofenceSetting::query()->where('is_active', true)->latest('id')->first();

        if ($setting) {
            $setting->update($data);
        } else {
            $setting = GeofenceSetting::query()->create($data + ['is_active' => true]);
        }

        $this->auditLogger->log(
            eventType: 'geofence_settings_updated',
            description: "Admin memperbarui konfigurasi geofence ({$setting->latitude}, {$setting->longitude}, radius {$setting->radius_meters} m, threshold liveness {$setting->liveness_threshold}).",
            user: $request->user(),
            metadata: $data,
            request: $request,
        );

        return back()->with('success', 'Pengaturan Geofencing & Liveness berhasil disimpan.');
    }

    public function testFonnte(Request $request): RedirectResponse
    {
        $this->fonnte->sendAlert(
            'test_notification',
            "[TEST NOTIFIKASI - SPPG Curug Cukanggalih 2]\nIntegrasi WhatsApp Fonnte berhasil diuji oleh {$request->user()->name} pada ".now()->format('d/m/Y H:i:s').' WIB.'
        );

        return back()->with('success', 'Pesan uji coba WhatsApp Fonnte telah diproses (cek Log WhatsApp untuk status pengiriman).');
    }
}
