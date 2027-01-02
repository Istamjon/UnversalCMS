<?php

namespace App\Cms;

use App\Enums\Status;
use App\Models\EntryTranslation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Tayyor sahifalar keshi. Kontent o'zgarsa versiya almashadi, eski nusxalar o'zi eskiradi. */
class PageCache
{
    public static function key(string $url): string
    {
        return 'page.'.Cache::rememberForever('cms.page_version', fn () => Str::random(8)).'.'.sha1($url);
    }

    /** @param list<string> $paths o'zgargan manzillar, webhook uchun */
    public static function flush(array $paths = []): void
    {
        Webhook::queue($paths);
        Cache::forever('cms.page_version', Str::random(8));
        Cache::forget('cms.next_publish');
    }

    /** Kesh muddati eng yaqin rejali nashrdan oshmaydi. */
    public static function ttl(): int
    {
        $max = (int) config('cms.page_cache_ttl');
        $next = Cache::remember('cms.next_publish', $max, fn () => EntryTranslation::where('status', Status::Published->value)
            ->where('published_at', '>', now())->min('published_at') ?? '');

        return $next === '' ? $max : max(1, min($max, (int) now()->diffInSeconds(Carbon::parse($next), false)));
    }
}
