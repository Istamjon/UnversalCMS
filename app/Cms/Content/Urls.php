<?php

namespace App\Cms\Content;

use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\Entry;
use App\Models\EntryTranslation;

class Urls
{
    public static function homeId(): ?int
    {
        $id = Settings::get('site.home_id');

        return $id ? (int) $id : null;
    }

    public static function localePrefix(string $locale): string
    {
        return $locale === Languages::default() ? '' : '/'.$locale;
    }

    public static function home(string $locale): string
    {
        return static::localePrefix($locale) ?: '/';
    }

    public static function archive(EntryType $type, string $locale): string
    {
        return static::localePrefix($locale).'/'.$type->prefix();
    }

    /** Tarjimaning saytdagi yo'li, masalan /ru/o-nas/komanda */
    public static function path(EntryTranslation $translation): string
    {
        $entry = $translation->entry;
        $locale = $translation->locale;

        if ($entry->id === static::homeId()) {
            return static::home($locale);
        }
        if ($entry->type !== EntryType::Page) {
            return static::archive($entry->type, $locale).'/'.$translation->slug;
        }

        $segments = [$translation->slug];
        $seen = [$entry->id];
        $parent = $entry->parent;
        while ($parent && ! in_array($parent->id, $seen, true)) {
            $seen[] = $parent->id;
            if ($slug = $parent->translation($locale)?->slug) {
                array_unshift($segments, $slug);
            }
            $parent = $parent->parent;
        }

        return static::localePrefix($locale).'/'.implode('/', $segments);
    }

    /** Tashqi manzil. Headless rejimda Next.js sayti manzili ishlatiladi. */
    public static function absolute(string $path): string
    {
        $base = Settings::get('site.mode') === 'headless' ? (string) Settings::get('site.headless_url') : '';
        $base = rtrim($base !== '' ? $base : url('/'), '/');

        return $base.($path === '/' ? '/' : '/'.ltrim($path, '/'));
    }

    /** @return array{0: string, 1: string} til va qolgan yo'l */
    public static function splitLocale(string $path): array
    {
        $path = trim($path, '/');
        [$first, $rest] = array_pad(explode('/', $path, 2), 2, '');
        if ($first !== Languages::default() && in_array($first, Languages::codes(), true)) {
            return [$first, $rest];
        }

        return [Languages::default(), $path];
    }

    /** Yo'l bo'yicha nashrdagi tarjimani topadi. */
    public static function find(string $path): ?EntryTranslation
    {
        [$locale, $rest] = static::splitLocale($path);

        if ($rest === '') {
            return ($id = static::homeId())
                ? EntryTranslation::live()->with('entry')->where('entry_id', $id)->where('locale', $locale)->first()
                : null;
        }

        $segments = explode('/', $rest);
        $slug = end($segments);

        foreach (EntryType::cases() as $type) {
            if ($type !== EntryType::Page && $segments[0] === $type->prefix()) {
                return count($segments) === 2
                    ? EntryTranslation::live()->with('entry')->where(['type' => $type->value, 'locale' => $locale, 'slug' => $slug])->first()
                    : null;
            }
        }

        $found = EntryTranslation::live()->with('entry')->where(['type' => 'page', 'locale' => $locale, 'slug' => $slug])->first();

        // Ota sahifalar yo'li to'liq mos kelishi shart, aks holda dublikat manzil paydo bo'ladi.
        return $found && static::path($found) === static::localePrefix($locale).'/'.$rest ? $found : null;
    }

    /** Sahifa va uning barcha avlodlari. @return list<int> */
    public static function descendantIds(Entry $entry): array
    {
        $all = [];
        $level = [$entry->id];
        while ($level) {
            $level = array_values(array_diff(Entry::whereIn('parent_id', $level)->pluck('id')->all(), $all, [$entry->id]));
            $all = [...$all, ...$level];
        }

        return $all;
    }
}
