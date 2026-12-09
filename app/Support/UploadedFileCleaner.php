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
            if ($clean === '' || str_contains($clean, '..')) {
                continue;
            }

            if (str_starts_with($clean, 'private/')) {
                Storage::disk('local')->delete($clean);
                continue;
            }

            if (str_starts_with($clean, '/storage/')) {
                $rel = ltrim(substr($clean, strlen('/storage/')), '/');
                if ($rel !== '') {
                    Storage::disk('public')->delete($rel);
                }
            }
        }
    }
}
