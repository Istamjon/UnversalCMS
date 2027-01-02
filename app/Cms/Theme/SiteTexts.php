<?php

namespace App\Cms\Theme;

use App\Cms\Languages;
use App\Cms\PageCache;
use App\Cms\Settings;
use Illuminate\Support\Arr;

/**
 * Saytdagi tayyor yozuvlar (lang/{til}/site.php) va ularning paneldan o'zgartirilgani.
 * O'zgartirilgani bazada turadi, shuning uchun CMS yangilanganda yo'qolmaydi. O'zgartirilmagani yangilanish bilan birga yangilanadi.
 */
class SiteTexts
{
    public const KEY = 'site.texts';

    public const MAX = 1000;

    /** CMS bilan kelgan matnlar. Bunday tilga fayl bo'lmasa, bo'sh. @return array<string, string> */
    public static function builtin(string $locale): array
    {
        $file = lang_path($locale.'/site.php');

        return preg_match('/^[a-z0-9-]+$/', $locale) && is_file($file) ? Arr::dot(require $file) : [];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(static::builtin('uz'));
    }

    /** @return array<string, string> */
    public static function changed(string $locale): array
    {
        return array_filter((array) (((array) Settings::get(self::KEY, []))[$locale] ?? []), 'is_string');
    }

    /** Saytda chiqadigan matnlar: faqat shu tilda bori. @return array<string, string> */
    public static function all(string $locale): array
    {
        return [...static::builtin($locale), ...static::changed($locale)];
    }

    /** Tarjimon yonida ko'rib turadigan matn. */
    public static function source(string $key): string
    {
        return static::all(Languages::default())[$key] ?? static::builtin('uz')[$key] ?? '';
    }

    /** Matn xatosi. Mumkin bo'lsa null. */
    public static function error(string $key, string $text): ?string
    {
        preg_match_all('/:[a-z]+\b/', static::builtin('uz')[$key] ?? '', $names);
        $lost = array_filter($names[0], fn (string $name) => ! preg_match('/'.$name.'\b/', $text));

        return match (true) {
            mb_strlen($text) > self::MAX => __('Matn juda uzun. Ko\'pi bilan :value belgi.', ['value' => self::MAX]),
            $lost !== [] => __('Matnda :value qolsin, o\'rniga qiymat chiqadi.', ['value' => implode(', ', $lost)]),
            default => null,
        };
    }

    /**
     * Berilgan matnlarni saqlaydi, berilmagani tegmaydi. Bo'sh matn yoki asliga teng matn CMS'nikiga qaytadi.
     *
     * @param  array<string, string>  $texts
     */
    public static function save(string $locale, array $texts): void
    {
        $builtin = static::builtin($locale);
        $changed = static::changed($locale);
        foreach (array_intersect_key($texts, array_flip(static::keys())) as $key => $text) {
            $text = trim($text);
            if ($text === '' || $text === ($builtin[$key] ?? null)) {
                unset($changed[$key]);
            } else {
                $changed[$key] = $text;
            }
        }
        $all = [...(array) Settings::get(self::KEY, []), $locale => $changed];
        Settings::put([self::KEY => array_filter($all)]);
        static::refresh();
    }

    public static function forget(string $locale): void
    {
        Settings::put([self::KEY => Arr::except((array) Settings::get(self::KEY, []), $locale)]);
        static::refresh();
    }

    private static function refresh(): void
    {
        app('translator')->setLoaded([]);
        PageCache::flush();
    }
}
