<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Cache TTL in seconds (1 hour).
     */
    private const CACHE_TTL = 3600;

    /**
     * Boot method to clear cache when settings are updated.
     */
    protected static function booted(): void
    {
        static::saved(function ($setting) {
            Cache::forget("platform_setting:{$setting->key}");
            Cache::forget('platform_settings:all');
        });

        static::deleted(function ($setting) {
            Cache::forget("platform_setting:{$setting->key}");
            Cache::forget('platform_settings:all');
        });
    }

    public static function getValue(string $key, $default = null): ?string
    {
        return Cache::remember("platform_setting:{$key}", self::CACHE_TTL, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }

    public static function getInt(string $key, int $default = 0): int
    {
        return (int) static::getValue($key, (string) $default);
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $val = static::getValue($key);
        if ($val === null) return $default;
        return in_array(strtolower($val), ['true', '1', 'yes']);
    }

    /**
     * Get all settings as key-value pairs (cached).
     */
    public static function allCached(): array
    {
        return Cache::remember('platform_settings:all', self::CACHE_TTL, function () {
            return static::pluck('value', 'key')->toArray();
        });
    }
}
