<?php

namespace App\Cms;

use App\Cms\Content\Urls;
use App\Cms\Seo\RedirectService;
use App\Enums\Status;
use App\Models\EntryTranslation;
use FilesystemIterator;
use Illuminate\Cache\FileStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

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
        Cache::forever('cms.published_until', now()->toDateTimeString());
    }

    /** Kesh muddati eng yaqin rejali nashrdan oshmaydi. */
    public static function ttl(): int
    {
        $max = (int) config('cms.page_cache_ttl');
        $next = static::nextPublish();

        return $next === '' ? $max : max(1, min($max, (int) now()->diffInSeconds(Carbon::parse($next), false)));
    }

    /** Oxirgi tozalashdan keyingi eng yaqin nashr vaqti: kelajakda yoki endigina o'tgan. */
    private static function nextPublish(): string
    {
        return (string) Cache::remember('cms.next_publish', (int) config('cms.page_cache_ttl'), fn () => EntryTranslation::where('status', Status::Published->value)
            ->where('published_at', '>', Cache::rememberForever('cms.published_until', fn () => now()->toDateTimeString()))->min('published_at') ?? '');
    }

    /**
     * Cron yo'q, shuning uchun har so'rov boshida ko'riladi: rejadagi matnning vaqti kelgan bo'lsa,
     * kesh yangilanadi, manzilidagi eski redirect olinadi va tashqi saytga xabar ketadi.
     */
    public static function tick(): void
    {
        $next = static::nextPublish();
        if ($next !== '' && ! Carbon::parse($next)->isFuture() && Cache::add('cms.publishing', 1, 30)) {
            $paths = EntryTranslation::live()->with('entry')->where('published_at', '>=', $next)->get()->map(fn (EntryTranslation $t) => Urls::path($t))->all();
            array_map(RedirectService::release(...), $paths);
            static::flush($paths);
            Cache::forget('cms.publishing');
        }
        if (Cache::getStore() instanceof FileStore && Cache::add('cms.sweep', 1, 3600)) {
            app()->terminating(fn () => rescue(fn () => static::sweep(Cache::getStore())));
        }
    }

    /** Fayl keshi eskirgan nusxani o'zi o'chirmaydi: tozalanmasa, hosting diski to'lib boradi. */
    public static function sweep(FileStore $store, float $seconds = 2): void
    {
        if (! is_dir($store->getDirectory())) {
            return;
        }
        $until = microtime(true) + $seconds;
        $now = now()->getTimestamp();
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($store->getDirectory(), FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD) as $file) {
            if (microtime(true) > $until) {
                return;
            }
            // Laravel fayl boshiga 10 xonali tugash vaqtini yozadi
            if ($file->isFile() && preg_match('/^[a-f0-9]{40}$/', $file->getFilename())) {
                $expires = (string) @file_get_contents($file->getPathname(), length: 10);
                if (ctype_digit($expires) && (int) $expires <= $now) {
                    @unlink($file->getPathname());
                }
            }
        }
    }
}
