<?php

namespace App\Cms\Theme;

use App\Cms\Settings;

/** Rasm va iframe'larni kechiktirib yuklash. Tayyor HTML ustida ishlaydi, shuning uchun har qanday temaga ta'sir qiladi. */
class LazyLoad
{
    /** Butun sahifa: sarlavhadagi logotip darhol yuklanadi. */
    public static function page(string $html): string
    {
        $start = stripos($html, '</header>');

        return $start === false ? self::content($html) : substr($html, 0, $start).self::content(substr($html, $start));
    }

    public static function content(string $html): string
    {
        foreach (['img' => 'media.lazy', 'iframe' => 'perf.lazy_iframes'] as $tag => $setting) {
            $on = (bool) Settings::get($setting, true);
            $html = (string) preg_replace_callback("~<{$tag}\\b[^>]*>~i", function (array $m) use ($on) {
                $tag = $m[0];
                if (str_contains($tag, 'fetchpriority="high"') || str_contains($tag, 'loading="eager"')) {
                    return $tag;
                }
                $has = str_contains($tag, 'loading="lazy"');

                return match (true) {
                    $on && ! $has => preg_replace('~\s*/?>$~', ' loading="lazy">', $tag),
                    ! $on && $has => str_replace(' loading="lazy"', '', $tag),
                    default => $tag,
                };
            }, $html);
        }

        return $html;
    }
}
