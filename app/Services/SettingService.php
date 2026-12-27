<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Pembaca setting key-value dengan cache 1 jam — docs/02 §7.
 * Flush otomatis saat admin menyimpan grup pengaturan (Fase 4).
 */
class SettingService
{
    private const CACHE_TTL_SECONDS = 3600;

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = Cache::remember(
            'settings.'.md5($key),
            self::CACHE_TTL_SECONDS,
            fn (): ?string => Setting::query()->where('key', $key)->value('value')
        );

        return $value ?? $default;
    }

    public static function set(string $key, mixed $value, string $type = 'string'): void
    {
        Setting::set($key, $value, $type);
        self::flush($key);
    }

    public static function flush(string $key): void
    {
        Cache::forget('settings.'.md5($key));
    }
}
