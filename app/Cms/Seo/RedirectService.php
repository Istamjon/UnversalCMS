<?php

namespace App\Cms\Seo;

use App\Cms\PageCache;
use App\Models\Redirect;
use Illuminate\Support\Facades\Cache;

class RedirectService
{
    public static function normalize(string $path): string
    {
        $path = rawurldecode((string) (parse_url(trim($path), PHP_URL_PATH) ?: '/'));

        return '/'.trim(preg_replace('~/+~', '/', $path), '/');
    }

    /** @return array<string, array{id:int,to:string,code:int}> */
    public static function map(): array
    {
        return Cache::rememberForever('cms.redirects', fn () => Redirect::where('is_active', true)->get()
            ->mapWithKeys(fn (Redirect $r) => [$r->from_path => ['id' => $r->id, 'to' => $r->to_url, 'code' => $r->code]])->all());
    }

    /** @return array{id:int,to:string,code:int}|null */
    public static function match(string $path): ?array
    {
        return static::map()[static::normalize($path)] ?? null;
    }

    /** Manzil ko'chdi: zanjir hosil bo'lmasligi uchun eski redirectlar ham yangi manzilga buriladi. */
    public static function moved(string $from, string $to): void
    {
        $from = static::normalize($from);
        $to = static::normalize($to);
        if ($from === $to) {
            return;
        }
        Redirect::where('to_url', $from)->update(['to_url' => $to]);
        Redirect::updateOrCreate(['from_hash' => sha1($from)], ['from_path' => $from, 'to_url' => $to, 'code' => 301, 'is_active' => true, 'is_auto' => true]);
        static::release($to);
    }

    /** Manzilda jonli sahifa bo'lsa, undan chiqadigan redirect olib tashlanadi. */
    public static function release(string $path): void
    {
        if (Redirect::where('from_hash', sha1(static::normalize($path)))->delete()) {
            static::flush();
        }
    }

    public static function flush(): void
    {
        Cache::forget('cms.redirects');
        PageCache::flush();
    }
}
