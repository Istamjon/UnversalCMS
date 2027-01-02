<?php

namespace App\Cms;

use App\Models\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;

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

    /**
     * Bayroq manzili: public/cms/flags/{til}.svg. Fayl bo'lmasa null.
     * uz va uz-cyrl kabi tillar bir xil ko'rinmasligi uchun qo'shimchali kod bayroqsiz qoladi, agar asosiysi ham bo'lsa.
     */
    public static function flag(string $code): ?string
    {
        $base = strtok($code, '-');
        if ($base !== $code && static::all()->contains('code', $base)) {
            return null;
        }
        $file = '/cms/flags/'.($base === 'en' ? 'gb' : $base).'.svg';

        return is_file(public_path($file)) ? $file : null;
    }

    /** Til belgisi: bayroq, u bo'lmasa kod. Nomi ekran o'quvchi va sichqoncha uchun qoladi. */
    public static function mark(string $code): HtmlString
    {
        $name = e(static::all()->firstWhere('code', $code)['name'] ?? strtoupper($code));
        $flag = static::flag($code);

        return new HtmlString($flag
            ? '<img class="cms-flag" src="'.e($flag).'" alt="'.$name.'" title="'.$name.'" width="24" height="18">'
            : '<abbr class="cms-flag-code" title="'.$name.'">'.e(strtoupper($code)).'</abbr>');
    }

    /** @param iterable<string> $codes */
    public static function marks(iterable $codes): HtmlString
    {
        return new HtmlString('<span class="cms-flags">'.collect($codes)->map(fn ($c) => static::mark($c)->toHtml())->implode('').'</span>');
    }

    /** Tanlash ro'yxati uchun (allowHtml bilan). @return array<string, string> */
    public static function markOptions(): array
    {
        return collect(static::codes())->mapWithKeys(fn ($c) => [$c => static::mark($c)->toHtml()])->all();
    }

    public static function flush(): void
    {
        Cache::forget('cms.languages');
        PageCache::flush();
    }
}
