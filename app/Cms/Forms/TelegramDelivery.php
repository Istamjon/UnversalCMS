<?php

namespace App\Cms\Forms;

use App\Cms\Languages;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Arizani Telegramga yetkazadi. Ariza avval bazaga yoziladi, xabar javobdan keyin ketadi.
 * Cron yo'q: yetmagan xabar saytga yoki panelga keyingi so'rov kelganda qayta yuboriladi.
 * form_submissions.telegram: {state: wait|sent|failed, tries, done: [chat], error, at}
 */
class TelegramDelivery
{
    public const TEMPLATE = "<b>{form}</b>\n\n{fields}\n\n{page}";

    /** Qayta urinishlar orasi, soniyada. Tugasa, "Yuborilmadi" bo'ladi va qo'lda yuborish mumkin. */
    private const DELAYS = [60, 300, 900, 3600, 10800, 43200, 86400];

    /** @return array{token: string, chats: list<string>, template: string}|null Yoqilmagan yoki to'ldirilmagan bo'lsa null */
    public static function config(?Form $form): ?array
    {
        $own = (array) ($form?->settings['telegram'] ?? []);
        if (($own['on'] ?? true) === false) {
            return null;
        }
        $token = TelegramBot::decrypt(($own['token'] ?? '') ?: Settings::get('telegram.token'));
        $chats = TelegramBot::chats(($own['chats'] ?? '') ?: Settings::get('telegram.chats'));

        return $token !== '' && $chats ? ['token' => $token, 'chats' => $chats, 'template' => trim((string) ($own['template'] ?? '')) ?: self::TEMPLATE] : null;
    }

    public static function queue(FormSubmission $s): void
    {
        try {
            if (! static::config($s->form)) {
                return;
            }
            $s->update(['telegram' => ['state' => 'wait', 'tries' => 0, 'done' => [], 'error' => ''], 'telegram_next_at' => now()]);
            Cache::forget('cms.telegram_next');
            static::later();
        } catch (Throwable $e) {
            Log::error('Telegram navbatiga qo\'yilmadi: '.$e->getMessage());
        }
    }

    /** Javob brauzerga yetgach ishlay oladigan server (PHP-FPM, LiteSpeed). Qolganida odam kutib qolardi. */
    public static function detached(): bool
    {
        return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request');
    }

    /** Joriy so'rov tugagach yuboradi. Ajrala olmaydigan serverda buni form.js ning /forms/pulse so'rovi bajaradi. */
    private static function later(): void
    {
        $request = request();
        if (static::detached() || ! $request->expectsJson() || $request->is('api/*', 'forms/pulse')) {
            app()->terminating(fn () => static::run());
        }
    }

    /** Har so'rov boshida: vaqti kelgan xabar bormi. Sayt sahifasi faqat javobni ajrata oladigan serverda yuboradi. */
    public static function tick(): void
    {
        $next = (string) Cache::remember('cms.telegram_next', 600, fn () => (string) FormSubmission::whereNotNull('telegram_next_at')->min('telegram_next_at'));
        if ($next !== '' && $next <= now()->toDateTimeString() && (static::detached() || request()->is('admin', 'admin/*', 'livewire*'))) {
            app()->terminating(fn () => static::run());
        }
    }

    public static function run(float $seconds = 10): void
    {
        $until = microtime(true) + $seconds;
        if (! Cache::add('cms.telegram_busy', 1, 60)) {
            return;
        }
        try {
            while (microtime(true) < $until && $s = FormSubmission::with('form')->where('telegram_next_at', '<=', now())->orderBy('telegram_next_at')->orderBy('id')->first()) {
                if (static::deliver($s) !== 'down') {
                    continue;
                }
                // Telegram umuman ochilmayapti: qolganlarini ham birma-bir kutib o'tirmaymiz
                FormSubmission::where('telegram_next_at', '<=', now())->update(['telegram_next_at' => now()->addMinute()]);
                break;
            }
        } catch (Throwable $e) {
            Log::error('Telegram navbati to\'xtadi: '.$e->getMessage());
        } finally {
            Cache::forget('cms.telegram_busy');
            Cache::forget('cms.telegram_next');
        }
    }

    /** Panel tugmasi: navbatni kutmasdan yuboradi. Xabar borgan chatga ikkinchi marta bormaydi. */
    public static function resend(FormSubmission $s): bool
    {
        $s->telegram = ['tries' => 0] + (array) $s->telegram;
        static::deliver($s);
        Cache::forget('cms.telegram_next');

        return ($s->telegram['state'] ?? '') === 'sent';
    }

    /** @return string sent, wait, failed yoki down (ulanib bo'lmadi) */
    private static function deliver(FormSubmission $s): string
    {
        // Jarayon yarmida uzilsa, xabar bir necha daqiqadan keyin yana navbatga chiqadi
        $s->forceFill(['telegram_next_at' => now()->addMinutes(3)])->save();
        $config = static::config($s->form);
        $state = (array) $s->telegram;
        $done = (array) ($state['done'] ?? []);
        $tries = (int) ($state['tries'] ?? 0) + 1;
        $error = $config ? '' : 'off';
        $final = ! $config;
        $wait = 0;
        if ($config) {
            $bot = new TelegramBot($config['token']);
            $text = static::text($s, $config['template']);
            foreach (array_diff($config['chats'], $done) as $chat) {
                $result = $bot->send($chat, $text);
                if ($result['error'] === '') {
                    $done[] = $chat;

                    continue;
                }
                // Bitta chat kutayotgan bo'lsa, boshqasining doimiy xatosi navbatni to'xtatmasin
                $final = $error === '' ? $result['final'] : $final && $result['final'];
                $error = $result['error'];
                $wait = max($wait, $result['wait']);
                if ((int) $error === 0 || (int) $error === 401) {
                    break;
                }
            }
        }
        $delay = self::DELAYS[$tries - 1] ?? null;
        $status = $error === '' ? 'sent' : ($final || $delay === null ? 'failed' : 'wait');
        $s->forceFill([
            'telegram' => ['state' => $status, 'tries' => $tries, 'done' => array_values($done), 'error' => $error, 'at' => now()->timestamp],
            'telegram_next_at' => $status === 'wait' ? now()->addSeconds(max($delay, $wait + 1)) : null,
        ])->save();
        if ($error === '') {
            Failures::clear(Failures::TELEGRAM);
        } elseif ($config) {
            Failures::record(Failures::TELEGRAM, $error);
            Log::warning('Ariza Telegramga yetmadi: '.$error);
        }

        return $config && (int) $error === 0 && $error !== '' ? 'down' : $status;
    }

    /** Shablon Telegram HTML'i, javoblar esa oddiy matn: ichidagi < va & xabarni buzmaydi. */
    public static function text(FormSubmission $s, string $template): string
    {
        $rows = $s->data
            ? array_map(fn (array $d) => [$d['key'], $d['label'], $d['value']], $s->data)
            : array_filter([['name', 'Ism', $s->name], ['phone', 'Telefon', $s->phone], ['email', 'Email', $s->email], ['message', 'Xabar', $s->message]], fn (array $r) => (string) $r[2] !== '');
        $say = fn (string $value, int $max) => e(mb_strlen($value) > $max ? mb_substr($value, 0, $max).'...' : $value);
        // Uzun javob qisqaradi, to'lig'i panelda qoladi
        foreach ([5000, 1500, 400, 100, 40] as $max) {
            $values = [
                'form' => $say($s->form->name ?? __('Ariza', [], Languages::default()), 120), 'page' => e((string) $s->page_url), 'panel' => e(SubmissionResource::getUrl(panel: 'admin')),
                'time' => ($s->created_at ?? now())->inSiteTime()->format('d.m.Y H:i'),
                'fields' => implode("\n", array_map(fn (array $r) => '<b>'.$say($r[1], min($max, 300)).(str_ends_with($r[1], '?') ? '' : ':').'</b> '.$say((string) $r[2], $max), $rows)),
            ];
            foreach ($rows as [$key, , $value]) {
                $values += [$key => $say((string) $value, $max)];
            }
            $text = static::fill($template, $values);
            if (TelegramBot::fits($text)) {
                return $text !== '' ? $text : $values['form'];
            }
        }

        return e(mb_substr(TelegramBot::plain($text), 0, 2000)).'...';
    }

    /** Hamma belgisi bo'sh chiqqan qator tushib qoladi. @param array<string, string> $values */
    private static function fill(string $template, array $values): string
    {
        $lines = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $template)) as $line) {
            $marks = preg_match_all('/\{([a-z][a-z0-9_]*)\}/', $line, $m);
            if (! $marks || array_filter($m[1], fn (string $k) => ($values[$k] ?? '') !== '')) {
                $lines[] = preg_replace_callback('/\{([a-z][a-z0-9_]*)\}/', fn (array $k) => $values[$k[1]] ?? '', $line);
            }
        }

        return trim((string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
    }

    /** Sinov tugmasi uchun to'ldirilgan ariza, bazaga yozilmaydi. */
    public static function sample(Form $form): FormSubmission
    {
        $data = [];
        foreach ($form->fields() as $f) {
            if ($f['type'] !== 'note') {
                $value = match ($f['type']) {
                    'tel' => '+998 90 123 45 67', 'email' => 'ali@example.com', 'name' => 'Ali Valiyev', 'number' => '1', 'date' => now()->format('Y-m-d'), 'consent' => 'Ha', 'file' => 'rezyume.pdf (1 MB)',
                    'select', 'radio', 'checks' => FormSchema::say($f['options'][0]['label'] ?? [], Languages::default()), default => __('Sinov xabari'),
                };
                $data[] = ['key' => $f['key'], 'type' => $f['type'], 'label' => FormSchema::say($f['label'], Languages::default()), 'value' => $value];
            }
        }

        return (new FormSubmission(['name' => 'Ali', 'data' => $data, 'page_url' => url('/')]))->setRelation('form', $form);
    }

    /** Arizadagi holat matni. @return array{text: string, color: string, error: string}|null */
    public static function status(FormSubmission $s): ?array
    {
        if (! $state = $s->telegram['state'] ?? null) {
            return null;
        }
        $error = (string) ($s->telegram['error'] ?? '');
        $why = match ($error) {
            '' => '', 'off' => __('Bot o\'chirilgan yoki sozlanmagan.'), default => TelegramBot::explain($error)
        };

        return match ($state) {
            'sent' => ['text' => __('Yuborildi'), 'color' => 'success', 'error' => ''],
            'wait' => ['text' => $error === '' || ! $s->telegram_next_at ? __('Navbatda') : __('Qayta yuboriladi: :value', ['value' => $s->telegram_next_at->inSiteTime()->format('d.m H:i')]), 'color' => 'warning', 'error' => $why],
            default => ['text' => __('Yuborilmadi'), 'color' => 'danger', 'error' => $why],
        };
    }
}
