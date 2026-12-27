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

    /**
     * Opsi dropdown folder tema dengan label status: versi manifest (tema
     * ZIP) dan tanda "(belum terdaftar)" bila belum ada baris Template.
     *
     * @return array<string, string> folder => label
     */
    public static function options(): array
    {
        $registered = \App\Models\Template::query()
            ->whereNotNull('folder_path')
            ->pluck('folder_path')
            ->unique()
            ->all();

        return collect(self::themes())
            ->mapWithKeys(function (string $folder) use ($registered): array {
                $label = $folder;
                $version = self::manifestVersion($folder);

                if ($version !== null) {
                    $label .= ' — v'.$version;
                }

                if (! in_array($folder, $registered, true)) {
                    $label .= ' (belum terdaftar)';
                }

                return [$folder => $label];
            })
            ->all();
    }

    /** Versi dari template.json tema ZIP; null untuk tema dev/git. */
    public static function manifestVersion(string $folder): ?string
    {
        $file = resource_path("views/templates/{$folder}/template.json");

        if (! is_file($file)) {
            return null;
        }

        $manifest = json_decode((string) @file_get_contents($file), true);

        return is_array($manifest) && filled($manifest['version'] ?? null)
            ? (string) $manifest['version']
            : null;
    }
}
