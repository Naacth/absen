<?php

namespace App\Services;

use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class WatermarkService
{
    /**
     * Resize proportionally (max 1280px), burn permanent server-side audit watermark via PHP GD,
     * and store ONLY the watermarked JPEG to disk. Raw unwatermarked file is never saved.
     *
     * @param  array{
     *     member: Member,
     *     division: Division,
     *     recorder: User,
     *     latitude: float,
     *     longitude: float,
     *     distance_meters: float,
     *     captured_at: Carbon,
     *     type?: string,
     *     is_admin_override?: bool
     * }  $context
     */
    public function processAndStore(UploadedFile|string $source, array $context): string
    {
        $binary = $this->extractBinary($source);
        $image = @imagecreatefromstring($binary);

        if (! $image instanceof GdImage) {
            throw new RuntimeException('Foto bukti tidak valid atau format gambar tidak didukung oleh PHP GD.');
        }

        $image = $this->applyExifOrientationIfNeeded($image, $source);
        $image = $this->resizeProportionally($image, (int) config('sppg.watermark.max_width', 1280));
        $this->burnWatermarkPanel($image, $context);

        $disk = (string) config('sppg.watermark.storage_disk', 'local');
        $dir = trim((string) config('sppg.watermark.storage_directory', 'attendance-watermarks'), '/');
        $dateFolder = $context['captured_at']->format('Y-m-d');
        $type = $context['type'] ?? 'checkin';
        $filename = sprintf(
            '%s/%s/div-%d-m-%d-%s-%s.jpg',
            $dir,
            $dateFolder,
            $context['division']->id,
            $context['member']->id,
            $type,
            Str::random(10)
        );

        ob_start();
        imagejpeg($image, null, (int) config('sppg.watermark.jpeg_quality', 84));
        $encoded = ob_get_clean();
        imagedestroy($image);

        if ($encoded === false) {
            throw new RuntimeException('Gagal mengompresi foto bukti ber-watermark.');
        }

        Storage::disk($disk)->put($filename, $encoded);

        return $filename;
    }

    private function extractBinary(UploadedFile|string $source): string
    {
        if ($source instanceof UploadedFile) {
            $content = file_get_contents($source->getRealPath());
            if ($content === false) {
                throw new RuntimeException('Gagal membaca file foto yang diunggah.');
            }

            return $content;
        }

        $raw = trim($source);
        if (str_contains($raw, ',')) {
            [, $raw] = explode(',', $raw, 2);
        }

        $decoded = base64_decode($raw, true);
        if ($decoded === false) {
            throw new RuntimeException('Data foto base64 tidak valid.');
        }

        return $decoded;
    }

    private function applyExifOrientationIfNeeded(GdImage $image, UploadedFile|string $source): GdImage
    {
        if (! $source instanceof UploadedFile || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($source->getRealPath());
        $orientation = $exif['Orientation'] ?? null;

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    private function resizeProportionally(GdImage $source, int $maxWidth): GdImage
    {
        $origW = imagesx($source);
        $origH = imagesy($source);

        if ($origW <= $maxWidth && $origW >= 640) {
            return $source;
        }

        // Ensure reasonable minimum canvas width (640px) so watermark text always fits legibly
        $targetW = $origW > $maxWidth ? $maxWidth : max(640, $origW);
        $targetH = max(480, (int) round(($origH / max(1, $origW)) * $targetW));

        $resized = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($resized, true);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
        imagedestroy($source);

        return $resized;
    }

    /**
     * Render dark semi-transparent panel at bottom of photo with all 7 FR-05 audit fields.
     *
     * @param  array<string, mixed>  $context
     */
    private function burnWatermarkPanel(GdImage $image, array $context): void
    {
        $width = imagesx($image);
        $height = imagesy($image);

        /** @var Member $member */
        $member = $context['member'];
        /** @var Division $division */
        $division = $context['division'];
        /** @var User $recorder */
        $recorder = $context['recorder'];
        /** @var Carbon $capturedAt */
        $capturedAt = $context['captured_at'];

        $isOverride = (bool) ($context['is_admin_override'] ?? false);
        $recorderLabel = $isOverride
            ? "ADMIN OVERRIDE oleh: {$recorder->name}"
            : "Dicatat oleh PJ: {$recorder->name}";

        $typeBadge = strtoupper((string) ($context['type'] ?? 'CHECK-IN'));
        $timestampWib = $capturedAt->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB';
        $coords = sprintf('%.6f, %.6f', (float) $context['latitude'], (float) $context['longitude']);
        $distance = sprintf('Jarak: %.1f meter dari titik SPPG', (float) $context['distance_meters']);

        $lines = [
            "SPPG CURUG CUKANGGALIH 2  |  {$typeBadge}",
            "Nama: {$member->full_name}  |  NIK: {$member->nik}",
            "Divisi: {$division->name} ({$division->code})",
            "Waktu Server: {$timestampWib}",
            "GPS: {$coords}  |  {$distance}",
            $recorderLabel,
        ];

        imagealphablending($image, true);

        $paddingX = max(16, (int) round($width * 0.025));
        $paddingY = max(14, (int) round($height * 0.02));
        $fontPath = $this->resolveFontPath();

        if ($fontPath !== null && function_exists('imagettftext')) {
            $fontSize = max(10, min(16, (int) round($width * 0.015)));
            $lineHeight = (int) round($fontSize * 1.65);
            $panelHeight = ($paddingY * 2) + (count($lines) * $lineHeight);
            $panelTop = max(0, $height - $panelHeight);

            $panelBg = imagecolorallocatealpha($image, 10, 15, 28, 30);
            $accentBar = imagecolorallocatealpha($image, 16, 185, 129, 10);
            $textWhite = imagecolorallocate($image, 248, 250, 252);
            $textAccent = imagecolorallocate($image, 52, 211, 153);
            $textMuted = imagecolorallocate($image, 203, 213, 225);

            imagefilledrectangle($image, 0, $panelTop, $width, $height, $panelBg);
            imagefilledrectangle($image, 0, $panelTop, $width, $panelTop + 4, $accentBar);

            $y = $panelTop + $paddingY + $fontSize;
            foreach ($lines as $idx => $line) {
                $color = match ($idx) {
                    0 => $textAccent,
                    1, 2 => $textWhite,
                    default => $textMuted,
                };

                imagettftext($image, $fontSize, 0, $paddingX, $y, $color, $fontPath, $line);
                $y += $lineHeight;
            }

            return;
        }

        // Fallback when no TTF font is available
        $lineHeight = 18;
        $panelHeight = ($paddingY * 2) + (count($lines) * $lineHeight);
        $panelTop = max(0, $height - $panelHeight);

        $panelBg = imagecolorallocatealpha($image, 10, 15, 28, 30);
        $textWhite = imagecolorallocate($image, 248, 250, 252);
        imagefilledrectangle($image, 0, $panelTop, $width, $height, $panelBg);

        $y = $panelTop + $paddingY;
        foreach ($lines as $line) {
            imagestring($image, 3, $paddingX, $y, $line, $textWhite);
            $y += $lineHeight;
        }
    }

    private function resolveFontPath(): ?string
    {
        $candidates = [
            base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf'),
            base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf'),
            'C:/Windows/Fonts/segoeui.ttf',
            'C:/Windows/Fonts/arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
