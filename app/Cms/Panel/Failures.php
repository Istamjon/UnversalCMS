<?php

namespace App\Cms\Panel;

use Illuminate\Support\Facades\Cache;

/** Orqa fonda bajarilmay qolgan ish. Keyingi muvaffaqiyatli urinish uni o'chiradi. */
class Failures
{
    public const MAIL = 'mail';

    public const WEBHOOK = 'webhook';

    public const TELEGRAM = 'telegram';

    public const CAPTCHA = 'captcha';

    public const BACKUP = 'backup';

    public static function record(string $kind, string $message): void
    {
        Cache::forever('cms.failed.'.$kind, ['at' => now()->timestamp, 'message' => mb_strimwidth(mb_scrub($message), 0, 200, '...')]);
    }

    public static function clear(string $kind): void
    {
        Cache::forget('cms.failed.'.$kind);
    }

    /** @return array{at: int, message: string}|null */
    public static function last(string $kind): ?array
    {
        return Cache::get('cms.failed.'.$kind);
    }
}
