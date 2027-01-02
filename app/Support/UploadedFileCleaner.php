<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class UploadedFileCleaner
{
    /**
     * Delete one or more stored files referenced by `/storage/...` public URL or `private/...` path.
     */
    public static function deleteStoredPath(?string ...$paths): void
    {
        foreach ($paths as $raw) {
            if (!$raw || !is_string($raw)) {
                continue;
            }

            $clean = trim($raw);
            if ($clean === '' || str_contains($clean, '..') || str_contains($clean, '\\') || str_contains($clean, "\0")) {
                continue;
            }

            if (str_starts_with($clean, 'private/')) {
                $disk = Storage::disk('local');
                $base = realpath($disk->path('private'));
                $full = $base ? realpath($disk->path($clean)) : false;
                if ($base !== false && $full !== false && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) {
                    $disk->delete($clean);
                }
                continue;
            }

            if (str_starts_with($clean, '/storage/')) {
                $rel = ltrim(substr($clean, strlen('/storage/')), '/');
                if ($rel !== '') {
                    $disk = Storage::disk('public');
                    $base = realpath($disk->path(''));
                    $full = $base ? realpath($disk->path($rel)) : false;
                    if ($base !== false && $full !== false && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) {
                        $disk->delete($rel);
                    }
                }
            }
        }
    }
}
