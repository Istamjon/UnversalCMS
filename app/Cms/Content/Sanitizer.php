<?php

namespace App\Cms\Content;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class Sanitizer
{
    private static ?HtmlSanitizer $html = null;

    public static function html(?string $html): string
    {
        self::$html ??= new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowElement('mark')
            ->allowAttribute('style', ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span'])
            ->allowAttribute('class', ['span'])
            ->allowAttribute('data-color', ['span', 'mark'])
            ->withAttributeSanitizer(new StyleSanitizer)
            ->withMaxInputLength(2_000_000));

        return StyleSanitizer::colors(self::$html->sanitize((string) $html));
    }

    /** Havola faqat xavfsiz ko'rinishda o'tadi (javascript: va shunga o'xshashlar tushib qoladi). */
    public static function url(?string $url): string
    {
        $url = trim((string) preg_replace('/[\x00-\x20\x7f]+/', '', (string) $url));
        if ($url === '' || preg_match('~^(https?://|mailto:|tel:|#|\?|/(?![/\\\\]))~i', $url)) {
            return $url;
        }

        return preg_match('~^[a-z0-9_\-]+(/|$|\?|#)~i', $url) ? '/'.$url : '';
    }

    /** Bloklarni saqlashdan oldin tozalaydi: "html" maydonlari, *_url maydonlari. */
    public static function blocks(mixed $value, string|int $key = ''): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = static::blocks($v, $k);
            }

            return $out;
        }
        if (is_string($value) && $key === 'html') {
            return static::html($value);
        }
        if (is_string($value) && ($key === 'url' || str_ends_with((string) $key, '_url'))) {
            return static::url($value);
        }

        return $value;
    }
}
