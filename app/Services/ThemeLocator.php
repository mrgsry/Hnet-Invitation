<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

/**
 * Daftar tema undangan yang tersedia — dibaca dari folder
 * `resources/views/templates/*` untuk select di form admin (docs/04 §3),
 * mencegah typo folder_path.
 */
class ThemeLocator
{
    public static function themes(): array
    {
        $path = resource_path('views/templates');

        if (! is_dir($path)) {
            return [];
        }

        $folders = File::directories($path);

        return collect($folders)
            ->map(fn (string $dir): string => basename($dir))
            ->sort()
            ->values()
            ->all();
    }
}
