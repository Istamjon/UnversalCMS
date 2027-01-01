<?php

namespace App\Cms\Content;

use App\Cms\Settings;
use App\Models\EntryTranslation;

/** Tashqi sayt uchun qoralama havolasi. Bazada saqlanmaydi: muddati va yozuv raqami imzo ichida. */
class PreviewToken
{
    private const HOURS = 2;

    public static function make(EntryTranslation $t): string
    {
        $data = $t->id.'.'.now()->addHours(self::HOURS)->getTimestamp();

        return $data.'.'.static::sign($data);
    }

    public static function find(string $token): ?EntryTranslation
    {
        if (! preg_match('/^(\d+)\.(\d+)\.([a-f0-9]{64})$/', $token, $m) || ! hash_equals(static::sign("{$m[1]}.{$m[2]}"), $m[3]) || (int) $m[2] < now()->getTimestamp()) {
            return null;
        }

        return EntryTranslation::with('entry')->whereHas('entry')->find((int) $m[1]);
    }

    /** Panel tugmasi uchun manzil: headless rejimda tashqi sayt, aks holda shu sayt. */
    public static function url(EntryTranslation $t): string
    {
        $site = rtrim((string) Settings::get('site.headless_url'), '/');
        if (Settings::get('site.mode') !== 'headless' || $site === '') {
            return route('preview', $t);
        }

        return $site.(Settings::get('site.preview_path') ?: '/api/preview').'?token='.static::make($t);
    }

    private static function sign(string $data): string
    {
        return hash_hmac('sha256', 'preview|'.$data, (string) config('app.key'));
    }
}
