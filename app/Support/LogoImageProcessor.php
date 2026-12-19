<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LogoImageProcessor
{
    /**
     * Normalize an uploaded brand/city logo on the public disk:
     * - Strips solid white outer box background (if uploaded as opaque JPEG/PNG)
     * - Auto-trims empty transparent margins so the artwork matches canonical header size
     * - Optionally recolors foreground strokes cleanly to pure white (#FFFFFF) for dark headers/footers
     * - Outputs a crisp 128px-tall transparent PNG matching the old canonical logos
     */
    public static function processAndStore(
        UploadedFile $file,
        string $directory = 'cities/logos',
        bool $forceWhite = true
    ): string {
        $directory = trim($directory, '/');

        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) {
            return '/storage/' . $file->store($directory, 'public');
        }

        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false || $raw === '') {
            return '/storage/' . $file->store($directory, 'public');
        }

        $src = @imagecreatefromstring($raw);
        if (!$src instanceof \GdImage) {
            return '/storage/' . $file->store($directory, 'public');
        }

        $src = self::toTrueColorWithAlpha($src);
        $w = imagesx($src);
        $h = imagesy($src);

        if ($w < 1 || $h < 1) {
            imagedestroy($src);
            return '/storage/' . $file->store($directory, 'public');
        }

        // Bound huge images before per-pixel pass so processing stays instant & memory-safe
        $maxDim = max($w, $h);
        if ($maxDim > 1400) {
            $scale = 1400 / $maxDim;
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $resized = imagecreatetruecolor($nw, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefill($resized, 0, 0, $transparent);
            imagecopyresampled($resized, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            $src = $resized;
            $w = $nw;
            $h = $nh;
        }

        // 1. Detect opaque white outer canvas & flood-fill strip it cleanly from borders
        $hasWhiteBg = self::hasOpaqueWhiteCorners($src, $w, $h);
        if ($hasWhiteBg) {
            self::floodFillRemoveWhiteBackground($src, $w, $h);
        }

        // 2. Locate tight bounding box of visible foreground pixels
        $minX = $w;
        $minY = $h;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($src, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha < 120) {
                    if ($x < $minX) {
                        $minX = $x;
                    }
                    if ($y < $minY) {
                        $minY = $y;
                    }
                    if ($x > $maxX) {
                        $maxX = $x;
                    }
                    if ($y > $maxY) {
                        $maxY = $y;
                    }
                }
            }
        }

        // If image has no visible pixels (e.g. completely transparent 1x1 stub), store raw file safely
        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($src);
            return '/storage/' . $file->store($directory, 'public');
        }

        $cropW = ($maxX - $minX) + 1;
        $cropH = ($maxY - $minY) + 1;

        // 3. Extract tight foreground crop & optionally convert foreground pixels to pure white
        $cropped = imagecreatetruecolor($cropW, $cropH);
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        $clear = imagecolorallocatealpha($cropped, 255, 255, 255, 127);
        imagefill($cropped, 0, 0, $clear);

        for ($y = 0; $y < $cropH; $y++) {
            for ($x = 0; $x < $cropW; $x++) {
                $rgba = imagecolorat($src, $minX + $x, $minY + $y);
                $alpha = ($rgba >> 24) & 0x7F;
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;

                if ($alpha >= 127) {
                    continue;
                }

                if ($forceWhite) {
                    if ($hasWhiteBg && min($r, $g, $b) >= 200 && max($r, $g, $b) >= 205) {
                        // Feather anti-aliased gray halo against white background into smooth white alpha
                        $edgeAlpha = (int) round(127 * (min($r, $g, $b) - 200) / 55);
                        $alpha = max($alpha, min(127, $edgeAlpha));
                    }
                    $color = imagecolorallocatealpha($cropped, 255, 255, 255, $alpha);
                } else {
                    $color = imagecolorallocatealpha($cropped, $r, $g, $b, $alpha);
                }

                imagesetpixel($cropped, $x, $y, $color);
            }
        }
        imagedestroy($src);

        // 4. Scale to match canonical 128px logo height (116px artwork + 6px border top/bottom)
        $targetInkH = 116;
        $pad = 6;
        $maxInkW = 640;

        $targetInkW = max(1, (int) round(($cropW / $cropH) * $targetInkH));
        if ($targetInkW > $maxInkW) {
            $targetInkW = $maxInkW;
            $targetInkH = max(1, (int) round(($cropH / $cropW) * $targetInkW));
        }

        $outW = $targetInkW + ($pad * 2);
        $outH = $targetInkH + ($pad * 2);

        $out = imagecreatetruecolor($outW, $outH);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        $outClear = imagecolorallocatealpha($out, 255, 255, 255, 127);
        imagefill($out, 0, 0, $outClear);
        imagecopyresampled($out, $cropped, $pad, $pad, 0, 0, $targetInkW, $targetInkH, $cropW, $cropH);
        imagedestroy($cropped);

        ob_start();
        imagepng($out, null, 6);
        $pngBytes = ob_get_clean();
        imagedestroy($out);

        if (!is_string($pngBytes) || $pngBytes === '') {
            return '/storage/' . $file->store($directory, 'public');
        }

        $filename = $directory . '/' . Str::random(40) . '.png';
        Storage::disk('public')->put($filename, $pngBytes);

        return '/storage/' . $filename;
    }

    private static function toTrueColorWithAlpha(\GdImage $src): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $transparent);
        imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
        imagedestroy($src);

        return $dst;
    }

    private static function hasOpaqueWhiteCorners(\GdImage $im, int $w, int $h): bool
    {
        $corners = [
            [0, 0],
            [$w - 1, 0],
            [0, $h - 1],
            [$w - 1, $h - 1],
        ];
        $whiteOpaque = 0;

        foreach ($corners as [$cx, $cy]) {
            $rgba = imagecolorat($im, $cx, $cy);
            $alpha = ($rgba >> 24) & 0x7F;
            $r = ($rgba >> 16) & 0xFF;
            $g = ($rgba >> 8) & 0xFF;
            $b = $rgba & 0xFF;

            if ($alpha <= 15 && $r >= 232 && $g >= 232 && $b >= 232) {
                $whiteOpaque++;
            }
        }

        return $whiteOpaque >= 3;
    }

    private static function floodFillRemoveWhiteBackground(\GdImage $im, int $w, int $h): void
    {
        $isBorderWhite = static function (int $rgba): bool {
            $alpha = ($rgba >> 24) & 0x7F;
            if ($alpha >= 120) {
                return true;
            }
            $r = ($rgba >> 16) & 0xFF;
            $g = ($rgba >> 8) & 0xFF;
            $b = $rgba & 0xFF;

            return $r >= 230 && $g >= 230 && $b >= 230;
        };

        $visited = [];
        $queue = new \SplQueue();

        for ($x = 0; $x < $w; $x++) {
            foreach ([0, $h - 1] as $y) {
                $idx = $y * $w + $x;
                if (!isset($visited[$idx]) && $isBorderWhite(imagecolorat($im, $x, $y))) {
                    $visited[$idx] = true;
                    $queue->enqueue([$x, $y]);
                }
            }
        }
        for ($y = 1; $y < $h - 1; $y++) {
            foreach ([0, $w - 1] as $x) {
                $idx = $y * $w + $x;
                if (!isset($visited[$idx]) && $isBorderWhite(imagecolorat($im, $x, $y))) {
                    $visited[$idx] = true;
                    $queue->enqueue([$x, $y]);
                }
            }
        }

        $clear = imagecolorallocatealpha($im, 255, 255, 255, 127);

        while (!$queue->isEmpty()) {
            [$cx, $cy] = $queue->dequeue();
            imagesetpixel($im, $cx, $cy, $clear);

            foreach ([[$cx + 1, $cy], [$cx - 1, $cy], [$cx, $cy + 1], [$cx, $cy - 1]] as [$nx, $ny]) {
                if ($nx < 0 || $nx >= $w || $ny < 0 || $ny >= $h) {
                    continue;
                }
                $nIdx = $ny * $w + $nx;
                if (isset($visited[$nIdx])) {
                    continue;
                }
                if ($isBorderWhite(imagecolorat($im, $nx, $ny))) {
                    $visited[$nIdx] = true;
                    $queue->enqueue([$nx, $ny]);
                }
            }
        }
    }
}
