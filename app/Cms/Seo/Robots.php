<?php

namespace App\Cms\Seo;

use App\Cms\Content\Urls;
use App\Cms\Settings;

/** robots.txt matni: muharrir ham, sayt ham shu yerdan oladi. */
class Robots
{
    public const KEY = 'seo.robots';

    public const DEFAULT = "User-agent: *\nDisallow: /admin\nDisallow: /preview";

    public static function text(): string
    {
        return trim((string) Settings::get(self::KEY)) ?: self::DEFAULT;
    }

    public static function body(): string
    {
        return Settings::get('seo.discourage') ? "User-agent: *\nDisallow: /\n" : static::text()."\n\nSitemap: ".Urls::absolute('/sitemap.xml')."\n";
    }

    /** Hamma robotga butun sayt yopilganmi. */
    public static function blocksAll(string $text): bool
    {
        $everyone = $inRules = false;
        foreach (preg_split('/\R/', $text) as $line) {
            if (! preg_match('/^\s*(user-agent|allow|disallow)\s*:\s*([^#]*)/i', $line, $m)) {
                continue;
            }
            $value = trim($m[2]);
            if (strtolower($m[1]) === 'user-agent') {
                // Ketma-ket kelgan User-agent qatorlari bitta guruh
                $everyone = ($inRules ? false : $everyone) || $value === '*';
                $inRules = false;
            } else {
                $inRules = true;
                if ($everyone && strtolower($m[1]) === 'disallow' && in_array($value, ['/', '/*', '*'], true)) {
                    return true;
                }
            }
        }

        return false;
    }
}
