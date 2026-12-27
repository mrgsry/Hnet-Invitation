<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Default `window.INVITATION` untuk tema hasil pasang ZIP (docs/06 §7).
 *
 * Tema dev memakai file PHP `config/templates/{folder}.php`; tema ZIP tidak
 * boleh membawa PHP (tidak terbaca setelah `config:cache` + vektor RCE),
 * sehingga default dibaca dari `template.json` di folder tema dan di-cache.
 */
class ThemeDefaults
{
    public const CACHE_PREFIX = 'theme-defaults.';

    /**
     * @return array<string, mixed>
     */
    public static function for(string $folder): array
    {
        if (! preg_match('/^[a-z0-9][a-z0-9-]{0,39}$/', $folder)) {
            return [];
        }

        return Cache::rememberForever(self::CACHE_PREFIX.$folder, function () use ($folder): array {
            $file = resource_path("views/templates/{$folder}/template.json");

            if (! is_file($file)) {
                return [];
            }

            $manifest = json_decode((string) @file_get_contents($file), true);
            $defaults = is_array($manifest) ? ($manifest['defaults'] ?? null) : null;

            return is_array($defaults) ? $defaults : [];
        });
    }

    public static function forget(string $folder): void
    {
        Cache::forget(self::CACHE_PREFIX.$folder);
    }
}
