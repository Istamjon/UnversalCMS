<?php

namespace App\Cms\Content;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/** Matn muharriridan faqat tekislash, matn va fon rangi o'tadi, qolgan style va class tashlanadi. */
class StyleSanitizer implements AttributeSanitizerInterface
{
    /** Matn ranglari: nomi, och va qorong'i ko'rinishdagi kodi. */
    public const COLORS = [
        'blue' => ['Ko\'k', '#1f5fbf', '#8fbaf4'], 'teal' => ['Moviy', '#0d6b78', '#7ccfdb'],
        'green' => ['Yashil', '#1d7d4f', '#7fd6a8'], 'amber' => ['Sariq', '#8a5a00', '#f0c36b'],
        'red' => ['Qizil', '#b3261e', '#ff9d8f'], 'purple' => ['Binafsha', '#6d3fc0', '#c4a8f5'],
        'gray' => ['Kulrang', '#5b6675', '#a9b4c2'],
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style', 'class', 'data-color'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($attribute === 'class') {
            return $element === 'span' && in_array('color', explode(' ', $value), true) ? 'color' : null;
        }
        if ($attribute === 'data-color') {
            return preg_match('/^(?:[a-z]{2,20}|#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8}))$/i', $value) ? $value : null;
        }

        return preg_match('/(?:^|;)\s*text-align:\s*(center|right|justify|end)\b/i', $value, $align) ? 'text-align: '.strtolower($align[1]) : null;
    }

    /** Rang nomi yoki kodi CSS'ga aylanadi. Oddiy "color" headless saytlar uchun: ularda temaning CSS fayli yo'q. */
    public static function colors(string $html): string
    {
        return (string) preg_replace_callback('~<(span|mark)\b[^>]*\bdata-color="([^"]+)"[^>]*>~', function (array $m) {
            if ($m[1] === 'mark') {
                return self::back($m[2]);
            }
            [, $light, $dark] = self::COLORS[$m[2]] ?? [null, $m[2], $m[2]];

            return str_starts_with($light, '#')
                ? '<span data-color="'.$m[2].'" class="color" style="color: '.$light.'; --color: '.$light.'; --dark-color: '.$dark.'">'
                : '<span>';
        }, $html);
    }

    /** Fon rangi istalgancha tanlanadi, shuning uchun ustidagi matn o'qiladigan rangni o'zi oladi. Xuddi shu hisob editor-colors.js ichida ham bor. */
    private static function back(string $color): string
    {
        if (! str_starts_with($color, '#')) {
            return '<mark>';
        }
        $light = self::isLight($color);

        return '<mark data-color="'.$color.'" class="'.($light ? 'on-light' : 'on-dark').'" style="background-color: '.$color.'; color: '.($light ? '#10262b' : '#ffffff').'">';
    }

    private static function isLight(string $hex): bool
    {
        $hex = ltrim($hex, '#');
        $hex = strlen($hex) < 6 ? preg_replace('/(.)/', '$1$1', $hex) : $hex;
        // Yarim shaffof rang oq fon ustida hisoblanadi.
        $alpha = strlen($hex) === 8 ? hexdec(substr($hex, 6)) / 255 : 1;
        $part = function (int $at) use ($hex, $alpha) {
            $value = (hexdec(substr($hex, $at, 2)) * $alpha + 255 * (1 - $alpha)) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $part(0) + 0.7152 * $part(2) + 0.0722 * $part(4) > 0.2;
    }
}
