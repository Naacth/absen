<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendancePhotoController extends Controller
{
    public function show(Request $request, Attendance $attendance): StreamedResponse
    {
        Gate::authorize('viewAttendance', $attendance);

        $type = $request->query('type', 'checkin');
        $path = $type === 'checkout'
            ? $attendance->checkout_photo_watermark_path
            : $attendance->photo_watermark_path;

        $disk = (string) config('sppg.watermark.storage_disk', 'local');

        if (! $path || ! Storage::disk($disk)->exists($path)) {
            abort(404, 'Foto bukti ber-watermark tidak ditemukan.');
        }

        return Storage::disk($disk)->response($path, basename($path), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
