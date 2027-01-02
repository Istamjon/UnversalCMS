<?php

namespace App\Cms;

use App\Models\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Languages
{
    /** @return Collection<int, array{code:string,hreflang:string,name:string,is_default:bool,is_active:bool}> */
    public static function all(): Collection
    {
        return collect(Cache::rememberForever('cms.languages', fn () => Language::orderByDesc('is_default')->orderBy('sort')->orderBy('id')
            ->get(['code', 'hreflang', 'name', 'is_default', 'is_active'])->map->toArray()->all()));
    }

    public static function active(): Collection
    {
        return static::all()->where('is_active', true)->values();
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return static::active()->pluck('code')->all();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return static::active()->pluck('name', 'code')->all();
    }

    public static function default(): string
    {
        return static::all()->firstWhere('is_default', true)['code'] ?? static::all()->first()['code'] ?? 'uz';
    }

    public static function hreflang(string $code): string
    {
        return static::all()->firstWhere('code', $code)['hreflang'] ?? $code;
    }

    public static function flush(): void
    {
        Cache::forget('cms.languages');
        PageCache::flush();
    }
}
