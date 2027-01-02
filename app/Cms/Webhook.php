<?php

namespace App\Cms;

use App\Cms\Panel\Failures;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Kontent o'zgarganini tashqi saytga (Next.js) bildiradi. So'rov oxirida bir marta yuboriladi. */
class Webhook
{
    /** @var array<string, true>|null */
    private static ?array $paths = null;

    /** @param list<string> $paths */
    public static function queue(array $paths = []): void
    {
        if (static::$paths === null) {
            if (! Settings::get('webhook.url')) {
                return;
            }
            app()->terminating(fn () => static::send());
        }
        static::$paths = (static::$paths ?? []) + array_fill_keys($paths, true);
    }

    public static function send(): void
    {
        $paths = static::$paths;
        static::$paths = null;
        $url = (string) Settings::get('webhook.url');
        if ($paths === null || $url === '') {
            return;
        }
        try {
            $body = json_encode(['event' => 'content.changed', 'at' => now()->toIso8601String(), 'paths' => array_keys($paths)], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $secret = Settings::get('webhook.secret');
            $headers = $secret ? ['X-Cms-Signature' => 'sha256='.hash_hmac('sha256', $body, Crypt::decryptString($secret))] : [];
            Http::withHeaders($headers)->withoutRedirecting()->connectTimeout(2)->timeout(4)
                ->withBody($body, 'application/json')->post($url)->throw();
            Failures::clear(Failures::WEBHOOK);
        } catch (Throwable $e) {
            Failures::record(Failures::WEBHOOK, $e->getMessage());
            Log::warning('Webhook yetib bormadi: '.$e->getMessage());
        }
    }
}
