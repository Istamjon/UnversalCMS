<?php

namespace App\Cms;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Settings
{
    /** @return array<string, mixed> */
    public static function all(): array
    {
        return Cache::rememberForever('cms.settings', fn () => DB::table('settings')->pluck('value', 'key')
            ->map(fn ($value) => json_decode((string) $value, true))->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::all()[$key] ?? $default;
    }

    /** Tarjima qilinadigan sozlama: so'ralgan til bo'sh bo'lsa, asosiy tilniki. */
    public static function text(string $key, string $locale, string $default = ''): string
    {
        $value = static::get($key);
        if (! is_array($value)) {
            return (string) ($value ?? $default);
        }

        return (string) (($value[$locale] ?? '') ?: ($value[Languages::default()] ?? '') ?: $default);
    }

    /** @param array<string, mixed> $values */
    public static function put(array $values): void
    {
        static::putQuietly($values);
        PageCache::flush();
    }

    /** Saytga aloqasi yo'q sozlama: sahifalar keshi va webhook tegmaydi. @param array<string, mixed> $values */
    public static function putQuietly(array $values): void
    {
        foreach ($values as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
        Cache::forget('cms.settings');
    }

    public static function flush(): void
    {
        Cache::forget('cms.settings');
        PageCache::flush();
    }
}
