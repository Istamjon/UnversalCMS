<?php

namespace App\Cms\Content;

/** Xarita havolasi faqat ma'lum xizmatlarning joylash (embed) manzili bo'lsa o'tadi. */
class MapEmbed
{
    private const ALLOWED = '~^https://(?:(?:www\.)?google\.[a-z.]{2,6}/maps/embed(?:/v1/[a-z]+)?\?|(?:maps\.google\.com|(?:www\.)?google\.com)/maps\?[^"<>\s]*output=embed|yandex\.(?:uz|ru|com|kz)/map-widget/v1/|(?:www\.)?openstreetmap\.org/export/embed\.html\?)[^"<>\s]*$~i';

    /** Foydalanuvchi butun iframe kodini qo'ysa ham, undan manzil olinadi. */
    public static function url(?string $value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('~<iframe\b[^>]*\bsrc=["\']([^"\']+)["\']~i', $value, $m)) {
            $value = html_entity_decode($m[1]);
        }

        return preg_match(self::ALLOWED, $value) ? $value : null;
    }
}
