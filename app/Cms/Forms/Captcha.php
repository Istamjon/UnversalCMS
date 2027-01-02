<?php

namespace App\Cms\Forms;

use App\Cms\Panel\Failures;
use App\Cms\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Saytdagi formalar uchun captcha. Yashirin maydon va vaqt belgisi doim ishlaydi, bu ularga qo'shimcha.
 * Xizmat javob bermasa yoki kalit eskirgan bo'lsa, ariza o'tkaziladi: mijozning xabari yo'qolgandan ko'ra spam yaxshi.
 */
class Captcha
{
    /** @var array<string, array{name: string, script: string, verify: string, field: string, object: string}> */
    public const PROVIDERS = [
        'turnstile' => ['name' => 'Cloudflare Turnstile', 'script' => 'https://challenges.cloudflare.com/turnstile/v0/api.js', 'verify' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify', 'field' => 'cf-turnstile-response', 'object' => 'turnstile'],
        'recaptcha' => ['name' => 'Google reCAPTCHA v2', 'script' => 'https://www.google.com/recaptcha/api.js', 'verify' => 'https://www.google.com/recaptcha/api/siteverify', 'field' => 'g-recaptcha-response', 'object' => 'grecaptcha'],
        'hcaptcha' => ['name' => 'hCaptcha', 'script' => 'https://js.hcaptcha.com/1/api.js', 'verify' => 'https://api.hcaptcha.com/siteverify', 'field' => 'h-captcha-response', 'object' => 'hcaptcha'],
    ];

    /** @return array{provider: string, key: string, secret: string}|null */
    public static function config(): ?array
    {
        $provider = (string) Settings::get('captcha.provider');
        $key = (string) Settings::get('captcha.key');
        $secret = TelegramBot::decrypt(Settings::get('captcha.secret'));

        return isset(self::PROVIDERS[$provider]) && $key !== '' && $secret !== '' ? compact('provider', 'key', 'secret') : null;
    }

    /** Saytdagi form.js uchun. @return array{key: string, script: string, object: string}|null */
    public static function widget(string $locale): ?array
    {
        if (! $config = static::config()) {
            return null;
        }
        $p = self::PROVIDERS[$config['provider']];

        return ['key' => $config['key'], 'object' => $p['object'], 'script' => $p['script'].'?render=explicit&onload=cmsCaptchaReady&hl='.$locale];
    }

    /** @param array<string, mixed> $input */
    public static function passes(array $input): bool
    {
        if (! $config = static::config()) {
            return true;
        }
        $token = $input[self::PROVIDERS[$config['provider']]['field']] ?? null;
        if (! is_string($token) || $token === '' || strlen($token) > 8000) {
            return false;
        }
        $result = static::ask($config['provider'], $config['secret'], $token);
        if ($result === null || static::isBadSecret($result)) {
            $why = $result === null ? 'xizmat javob bermadi' : implode(', ', $result['errors']);
            Failures::record(Failures::CAPTCHA, $why);
            Log::warning('Captcha tekshirilmadi, ariza o\'tkazildi: '.$why);

            return true;
        }
        if ($result['ok']) {
            Failures::clear(Failures::CAPTCHA);
        }

        return $result['ok'];
    }

    /** Saqlashdan oldin: kalit xizmatga notanish bo'lsa, xato matni. Xizmatga ulanib bo'lmasa, tekshirilmaydi. */
    public static function secretError(string $provider, string $secret): ?string
    {
        $result = isset(self::PROVIDERS[$provider]) ? static::ask($provider, $secret, 'sinov') : null;

        return $result && static::isBadSecret($result) ? __('Maxfiy kalit noto\'g\'ri. Uni xizmat sahifasidan qayta nusxalang.') : null;
    }

    /** @param array{ok: bool, errors: list<string>} $result */
    private static function isBadSecret(array $result): bool
    {
        return array_intersect($result['errors'], ['invalid-input-secret', 'missing-input-secret', 'sitekey-secret-mismatch']) !== [];
    }

    /** @return array{ok: bool, errors: list<string>}|null Ulanib bo'lmasa null */
    private static function ask(string $provider, string $secret, string $token): ?array
    {
        try {
            $response = Http::asForm()->connectTimeout(4)->timeout(8)->post(self::PROVIDERS[$provider]['verify'], ['secret' => $secret, 'response' => $token]);

            return is_bool($ok = $response->json('success')) ? ['ok' => $ok, 'errors' => array_values(array_filter((array) $response->json('error-codes'), 'is_string'))] : null;
        } catch (Throwable) {
            return null;
        }
    }
}
