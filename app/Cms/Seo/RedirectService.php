<?php

namespace App\Cms\Seo;

use App\Cms\Content\Urls;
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

    /** Shu saytning o'zidagi yo'l. Tashqi manzil bo'lsa null. */
    private static function local(string $url): ?string
    {
        if (! str_starts_with($url, '/')) {
            $hosts = array_map(fn ($u) => strtolower((string) parse_url($u, PHP_URL_HOST)), [url('/'), (string) config('app.url'), Urls::absolute('/')]);
            if (! in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), $hosts, true)) {
                return null;
            }
        }

        return static::normalize($url);
    }

    /** Yo'naltirish o'ziga qaytib keladimi. Saytning o'zi qo'shadigan burilishlar ham hisobga olinadi. */
    public static function loops(string $from, string $to): bool
    {
        $from = static::normalize($from);
        $to = static::local($to);
        for ($i = 0; $i < 20 && $to !== null; $i++) {
            if ($to === $from) {
                return true;
            }
            $next = static::match($to)['to'] ?? Urls::canonicalPath($to);
            if ($next === null) {
                return false;
            }
            $to = static::local($next);
        }

        return $to !== null;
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
