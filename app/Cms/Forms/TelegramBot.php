<?php

namespace App\Cms\Forms;

use App\Cms\Settings;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** Telegram Bot API bilan gaplashadi. Xato matni "kod: tavsif" ko'rinishida, token unga hech qachon tushmaydi. */
class TelegramBot
{
    public const API = 'https://api.telegram.org';

    public const TOKEN = '/^\d{5,15}:[\w-]{30,60}$/';

    /** ID, @kanal yoki guruh mavzusi bilan: -1001234567890/15 */
    public const CHAT = '~^(-?\d{4,20}|@[A-Za-z]\w{3,31})(/\d{1,10})?$~';

    public const MAX_CHATS = 5;

    private const LIMIT = 4096;

    /** @param  string|null  $api  sinovda hali saqlanmagan manzil */
    public function __construct(private readonly string $token, private readonly ?string $api = null) {}

    /** Bazadagi token shifrlangan. Kalit almashgan bo'lsa, token yo'q deb hisoblanadi. */
    public static function decrypt(mixed $token): string
    {
        return is_string($token) && $token !== '' ? (string) rescue(fn () => Crypt::decryptString($token), '', false) : '';
    }

    /** @return list<string> */
    public static function chats(mixed $text): array
    {
        return is_string($text) ? array_values(array_unique(preg_split('/[\s,;]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [])) : [];
    }

    public static function chatsError(mixed $text): ?string
    {
        $chats = static::chats($text);

        return count($chats) > self::MAX_CHATS || array_filter($chats, fn (string $c) => ! preg_match(self::CHAT, $c))
            ? __('Chat ID noto\'g\'ri. Masalan: 123456789, -1001234567890 yoki @kanal. Ko\'pi bilan 5 ta, vergul bilan ajrating.') : null;
    }

    public static function tokenError(mixed $token): ?string
    {
        return is_string($token) && preg_match(self::TOKEN, $token) ? null : __('Token noto\'g\'ri. Uni BotFather bergan ko\'rinishda yozing: 123456789:AA...');
    }

    /** @return array{error: string, final: bool, wait: int} error bo'sh bo'lsa, yetib bordi. final: qayta urinish yordam bermaydi */
    public function send(string $chat, string $html, int $timeout = 6): array
    {
        [$id, $thread] = [...explode('/', $chat), null];
        $body = ['chat_id' => $id, 'text' => $html, 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true], ...($thread ? ['message_thread_id' => (int) $thread] : [])];
        $result = $this->call('sendMessage', $body, $timeout);
        if (str_contains($result['error'], 'parse entities')) {
            // Shablondagi teg xato: bezaksiz bo'lsa ham xabar borsin
            unset($body['parse_mode']);
            $body['text'] = static::plain($html);
            $result = $this->call('sendMessage', $body, $timeout);
        }
        if ($moved = $result['moved']) {
            $result = $this->call('sendMessage', ['chat_id' => $moved] + $body, $timeout);
        }

        return ['error' => $result['error'], 'final' => $result['final'], 'wait' => $result['wait']];
    }

    /** Botga yozgan odamlar va bot qo'shilgan guruhlar. @return array{chats: list<array{id: string, name: string}>, error: string} */
    public function seen(): array
    {
        $result = $this->call('getUpdates', ['limit' => 100, 'timeout' => 0], 8);
        $chats = [];
        foreach ((array) $result['data'] as $update) {
            foreach (array_filter((array) $update, 'is_array') as $event) {
                $chat = $event['chat'] ?? null;
                if (is_array($chat) && isset($chat['id'])) {
                    $name = trim(($chat['title'] ?? '') ?: ($chat['first_name'] ?? '').' '.($chat['last_name'] ?? '')) ?: (string) ($chat['username'] ?? $chat['id']);
                    $chats[$chat['id']] = ['id' => (string) $chat['id'], 'name' => Str::limit($name, 60)];
                }
            }
        }

        return ['chats' => array_values($chats), 'error' => $result['error']];
    }

    /** @return array{data: mixed, error: string, final: bool, wait: int, moved: string} */
    private function call(string $method, array $body, int $timeout): array
    {
        $none = ['data' => null, 'error' => '', 'final' => false, 'wait' => 0, 'moved' => ''];
        try {
            $response = Http::withoutRedirecting()->connectTimeout(3)->timeout($timeout)->acceptJson()->asJson()->post($this->api().'/bot'.$this->token.'/'.$method, $body);
        } catch (Throwable $e) {
            return ['error' => '0: '.static::scrub($e->getMessage())] + $none;
        }
        $data = $response->json();
        if (! is_array($data) || ! isset($data['ok'])) {
            // Hosting yoki provayder to'siq sahifasi: bu Telegram javobi emas
            return ['error' => '0: HTTP '.$response->status()] + $none;
        }
        if ($data['ok'] === true) {
            return ['data' => $data['result'] ?? null] + $none;
        }

        return $this->refused($data, $response) + $none;
    }

    private function refused(array $data, Response $response): array
    {
        $code = (int) ($data['error_code'] ?? $response->status());
        $moved = (string) ($data['parameters']['migrate_to_chat_id'] ?? '');

        return [
            'error' => $code.': '.static::scrub((string) ($data['description'] ?? '')), 'final' => $code >= 400 && $code < 500 && $code !== 429,
            'wait' => max(0, (int) ($data['parameters']['retry_after'] ?? 0)), 'moved' => $moved,
        ];
    }

    private function api(): string
    {
        return rtrim((string) (($this->api ?? Settings::get('telegram.api')) ?: self::API), '/');
    }

    private static function scrub(string $text): string
    {
        return Str::limit(mb_scrub((string) preg_replace('/\d{5,15}(:|%3A)[\w-]{20,}/i', '***', $text)), 220);
    }

    /** "kod: tavsif" ni nima qilish kerakligiga aylantiradi. */
    public static function explain(string $error): string
    {
        $code = (int) $error;
        $hint = match (true) {
            $code === 0 => __('Hosting Telegramga ulana olmadi. Provayder uni to\'sgan bo\'lishi mumkin: undan api.telegram.org ga chiqishni ochishni so\'rang.'),
            $code === 401 || $code === 404 => __('Bot tokeni noto\'g\'ri yoki bekor qilingan. BotFather\'dan yangisini oling.'),
            $code === 403 => __('Bot bu chatga yoza olmaydi. Botga /start yuboring, guruh yoki kanalga esa botni qo\'shing.'),
            $code === 409 => __('Bot boshqa xizmatga ulangan, chatlarni topib bo\'lmaydi. Chat ID\'ni qo\'lda yozing.'),
            $code === 429 => __('Telegram ko\'p xabar sabab kutishni so\'radi.'),
            str_contains($error, 'chat not found') => __('Chat topilmadi. ID\'ni tekshiring va botga /start yuboring.'),
            str_contains($error, 'thread not found') => __('Guruhda bunday mavzu yo\'q. ID oxiridagi raqamni tekshiring.'),
            str_contains($error, 'not enough rights') => __('Botga guruh yoki kanalda yozish huquqini bering.'),
            default => __('Telegram xabarni qabul qilmadi.'),
        };

        return $hint.' ('.$error.')';
    }

    public static function plain(string $html): string
    {
        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Telegram uzunlikni UTF-16 birliklarida o'lchaydi. */
    public static function fits(string $html): bool
    {
        return strlen(mb_convert_encoding(static::plain($html), 'UTF-16LE', 'UTF-8')) / 2 <= self::LIMIT;
    }
}
