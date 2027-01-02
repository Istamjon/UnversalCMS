<?php

namespace App\Cms\Forms;

/**
 * Formaning o'z CSS kodi. Har selektor shu forma ichiga bog'lanadi, shuning uchun sahifaning qolgan qismiga tegmaydi.
 * Brauzer boshqacha o'qishi mumkin bo'lgan yozuv taxmin qilinmaydi: xato qator raqami bilan qaytadi va kod saytga chiqmaydi.
 */
class FormCss
{
    public const MAX = 40000;

    private const MAX_DEPTH = 12;

    private int $at = 0;

    private int $depth = 0;

    /** @var array<string, string> animatsiya va shriftlarning shu formaga xos nomlari */
    private array $names = [];

    private function __construct(private readonly string $css, private readonly string $key) {}

    public static function root(string $key): string
    {
        return '#form-'.$key;
    }

    /** @return array{css: string, error: string} error bo'lsa, css bo'sh */
    public static function compile(string $css, string $key): array
    {
        $css = str_replace(["\r\n", "\r", "\f"], "\n", $css);
        try {
            if (strlen($css) > self::MAX) {
                throw new CssError(__('Kod juda uzun. Ko\'pi bilan :value belgi.', ['value' => self::MAX]));
            }
            if (! mb_check_encoding($css, 'UTF-8') || str_contains($css, "\0")) {
                throw new CssError(__('Kodda noto\'g\'ri belgi bor.'));
            }
            $self = new self($css, $key);
            $self->learn($css);

            return ['css' => $self->rules(false), 'error' => ''];
        } catch (CssError $e) {
            return ['css' => '', 'error' => $e->getMessage()];
        }
    }

    /**
     * Bitta elementning kodi: qavslarsiz xossalar va & bilan boshlanadigan ichki qoidalar.
     *
     * @return array{css: string, error: string}
     */
    public static function body(string $css, string $selector, string $key, string $sheet = ''): array
    {
        $css = str_replace(["\r\n", "\r", "\f"], "\n", $css);
        try {
            if (strlen($css) > self::MAX || ! mb_check_encoding($css, 'UTF-8') || str_contains($css, "\0")) {
                throw new CssError(__('Kodda noto\'g\'ri belgi bor.'));
            }
            $self = new self($css."\n}", $key);
            $self->learn($sheet);
            $self->depth = 1;
            $out = $self->rules(true, true);
            if ($self->at < strlen($self->css)) {
                $self->fail(__('Ortiqcha } belgisi.'), $self->at - 1);
            }

            return ['css' => $out === '' ? '' : $selector.'{'.$out.'}', 'error' => ''];
        } catch (CssError $e) {
            return ['css' => '', 'error' => $e->getMessage()];
        }
    }

    private function learn(string $css): void
    {
        $bare = (string) preg_replace('~/\*.*?\*/~s', ' ', $css);
        preg_match_all('/@(?:-webkit-)?keyframes\s+([\w-]+)/i', $bare, $frames);
        preg_match_all('/@font-face\s*\{[^}]*?font-family\s*:\s*(["\']?)([^"\';}]+)\1/i', $bare, $fonts);
        foreach ([...$frames[1], ...array_map('trim', $fonts[2])] as $name) {
            $this->names[$name] = 'form-'.$this->key.'-'.preg_replace('/[^\w-]+/', '-', $name);
        }
    }

    /** Qoidalar ro'yxati: butun kod yoki @media ichi. $nested: boshqa qoida ichida turibdi. */
    private function rules(bool $nested, bool $inside = false): string
    {
        $out = '';
        while (true) {
            [$text, $end, $from] = $this->chunk();
            if ($end === '{') {
                $out .= $this->block($text, $from, $nested);
            } elseif ($end === ';') {
                if ($text !== '') {
                    str_starts_with($text, '@') ? $this->at($text, $from) : ($nested ? $out .= $this->declaration($text, $from) : $this->fail(__('{ belgisi yetishmaydi.'), $from));
                }
            } else {
                if ($text !== '') {
                    $nested ? $out .= $this->declaration($text, $from) : $this->fail(__('{ belgisi yetishmaydi.'), $from);
                }
                if (($end === '}') !== $inside) {
                    $this->fail($inside ? __('} belgisi yetishmaydi.') : __('Ortiqcha } belgisi.'), $this->at);
                }

                return $out;
            }
        }
    }

    private function block(string $head, int $from, bool $nested): string
    {
        if ($head === '') {
            $this->fail(__('Selektor yozilmagan.'), $from);
        }
        if (++$this->depth > self::MAX_DEPTH) {
            $this->fail(__('Juda ko\'p ichma-ich qoida.'), $from);
        }
        if (! str_starts_with($head, '@')) {
            $selector = $this->selector($head, $from, $nested);
            $out = $selector.'{'.$this->rules(true, true).'}';
        } else {
            $name = $this->at($head, $from);
            $out = match ($name) {
                'media', 'supports', 'container', 'starting-style' => $head.'{'.$this->rules($nested, true).'}',
                'font-face' => $nested ? $this->fail(__('Buni boshqa qoida ichida yozib bo\'lmaydi.'), $from) : '@font-face{'.$this->rules(true, true).'}',
                default => $nested ? $this->fail(__('Buni boshqa qoida ichida yozib bo\'lmaydi.'), $from) : $this->frames($head, $from),
            };
        }
        $this->depth--;

        return $out;
    }

    private function frames(string $head, int $from): string
    {
        if (! preg_match('/^@(-webkit-)?keyframes\s+([\w-]+)$/i', $head, $m)) {
            $this->fail(__('Animatsiya nomi noto\'g\'ri.'), $from);
        }
        $out = '@'.$m[1].'keyframes '.$this->names[$m[2]].'{';
        while (true) {
            [$text, $end, $start] = $this->chunk();
            if ($end === '}' && $text === '') {
                return $out.'}';
            }
            if ($end !== '{' || ! preg_match('/^(from|to|[\d.]+%)(\s*,\s*(from|to|[\d.]+%))*$/i', $text)) {
                $this->fail($end === '' ? __('} belgisi yetishmaydi.') : __('Animatsiya ichida from, to yoki foiz yoziladi.'), $start);
            }
            $out .= $text.'{';
            do {
                [$text, $end, $start] = $this->chunk();
                if ($end === '{' || $end === '') {
                    $this->fail(__('} belgisi yetishmaydi.'), $start);
                }
                $out .= $text === '' ? '' : $this->declaration($text, $start);
            } while ($end !== '}');
            $out .= '}';
        }
    }

    /** Ruxsat etilgan @qoida nomi. */
    private function at(string $text, int $from): string
    {
        $name = preg_match('/^@(?:-webkit-)?([a-z-]+)/i', $text, $m) ? strtolower($m[1]) : '';
        if (! in_array($name, ['media', 'supports', 'container', 'starting-style', 'font-face', 'keyframes'], true)) {
            $this->fail(__(':value bu yerda ishlamaydi.', ['value' => '@'.$name]), $from);
        }

        return $name;
    }

    /** Selektorni forma ichiga bog'laydi. .cms-form, :root va & formaning o'zini bildiradi. */
    private function selector(string $text, int $from, bool $nested): string
    {
        $root = static::root($this->key);
        $out = [];
        foreach ($this->split($text) as $part) {
            if ($part === '' || str_starts_with($part, '--') || preg_match('/[;!]/', $part)) {
                $this->fail(__('Selektor noto\'g\'ri.'), $from);
            }
            if ($nested) {
                // Ichki qoida doim & dan boshlanadi: ":not(&)" kabi yozuv formadan tashqariga chiqmasin
                $out[] = str_starts_with($part, '&') ? $part : '& '.$part;
            } elseif (preg_match('/^(\.cms-form|:root|:host|:scope|&|'.preg_quote($root, '/').')(?![\w-])/', $part, $m)) {
                $out[] = $root.substr($part, strlen($m[0]));
            } else {
                $out[] = $root.' '.$part;
            }
        }

        return implode(',', $out);
    }

    /** @return list<string> Qavs va qo'shtirnoqdan tashqaridagi vergul bo'yicha bo'laklar */
    private function split(string $text): array
    {
        $out = [''];
        $open = 0;
        preg_match_all('/"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|\\\\.|./su', $text, $m);
        foreach ($m[0] as $c) {
            $open += match ($c) {
                '(', '[' => 1, ')', ']' => -1, default => 0
            };
            if ($c === ',' && $open === 0) {
                $out[] = '';
            } else {
                $out[count($out) - 1] .= $c;
            }
        }

        return array_map('trim', $out);
    }

    private function declaration(string $text, int $from): string
    {
        if (! preg_match('/^(--[\w-]+|-?[a-z][a-z-]*)\s*:\s*(.*)$/is', $text, $m) || (trim($m[2]) === '' && ! str_starts_with($m[1], '--'))) {
            $this->fail(__('"xossa: qiymat;" ko\'rinishida yozing.'), $from);
        }
        [, $name, $value] = $m;
        $bare = (string) preg_replace('/"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|\((?:[^()]|(?R))*\)/s', '', $value);
        if (! str_starts_with($name, '--') && str_contains($bare, ':')) {
            $this->fail(__('Qator oxirida ; belgisi qolib ketgan.'), $from);
        }
        if ($this->names && preg_match('/^(--.*|(-webkit-)?animation(-name)?|font(-family)?)$/i', $name)) {
            $value = preg_replace_callback('/(?<![\w-])('.implode('|', array_map(fn ($n) => preg_quote((string) $n, '/'), array_keys($this->names))).')(?![\w-])/', fn (array $n) => $this->names[$n[1]], $value);
        }

        return $name.':'.$value.';';
    }

    /**
     * Keyingi { } ; belgisigacha bo'lgan matn, izohlarsiz.
     *
     * @return array{0: string, 1: string, 2: int} matn, tugatgan belgi (kod tugasa bo'sh) va boshlangan joyi
     */
    private function chunk(): array
    {
        $css = $this->css;
        $size = strlen($css);
        $text = '';
        $from = null;
        $open = [];
        while ($this->at < $size) {
            $c = $css[$this->at];
            if ($c === '/' && ($css[$this->at + 1] ?? '') === '*') {
                $end = strpos($css, '*/', $this->at + 2);
                $end === false && $this->fail(__('Izoh yopilmagan: */ yetishmaydi.'), $this->at);
                $this->at = $end + 2;
                $text .= ' ';

                continue;
            }
            if ($from === null && ! ctype_space($c)) {
                $from = $this->at;
            }
            if ($c === '"' || $c === "'") {
                $text .= $this->quoted($c);

                continue;
            }
            if ($c === '\\') {
                // \75rl( kabi yashirin yozuv: qo'shtirnoqdan tashqarida faqat belgini ajratish mumkin
                if (! preg_match('/\G\\\\[^\w\s]/', $css, $m, 0, $this->at) || ord($m[0][1]) > 126) {
                    $this->fail(__('\\ belgisidan keyin harf yoki raqam faqat qo\'shtirnoq ichida yoziladi.'), $this->at);
                }
                $text .= $m[0];
                $this->at += 2;

                continue;
            }
            if (! $open && ($c === '{' || $c === '}' || $c === ';')) {
                $this->at++;

                return [trim($text), $c, $from ?? $this->at];
            }
            if ($c === '<' && in_array($css[$this->at + 1] ?? '', ['/', '!'], true)) {
                $this->fail(__('Bu yerga faqat CSS yoziladi, HTML emas.'), $this->at);
            }
            if ($c === '(' || $c === '[') {
                if (preg_match('/url$/i', $text)) {
                    $text .= $this->url();

                    continue;
                }
                $open[] = [$c === '(' ? ')' : ']', $this->at];
            } elseif ($c === ')' || $c === ']') {
                if (! $open || array_pop($open)[0] !== $c) {
                    $this->fail(__('Ortiqcha :value belgisi.', ['value' => $c]), $this->at);
                }
            } elseif ($open && ($c === '{' || $c === '}' || $c === ';')) {
                break;
            }
            $text .= $c;
            $this->at++;
        }
        if ($open) {
            $this->fail(__(':value belgisi yetishmaydi.', ['value' => end($open)[0]]), end($open)[1]);
        }

        return [trim($text), '', $from ?? $this->at];
    }

    private function quoted(string $quote): string
    {
        if (! preg_match('/\G'.$quote.'((?:[^'.$quote.'\\\\\n]|\\\\.)*+)'.$quote.'/s', $this->css, $m, 0, $this->at)) {
            $this->fail(__('Qo\'shtirnoq yopilmagan.'), $this->at);
        }
        $this->at += strlen($m[0]);

        // "</style>" matn ichida ham sahifani buzmasin
        return str_replace('<', '\\3c ', $m[0]);
    }

    private function url(): string
    {
        $from = $this->at;
        if (! preg_match('/\G\(\s*(?:"([^"\\\\\n]*)"|\'([^\'\\\\\n]*)\'|([^"\'()\\\\\s]*))\s*\)/', $this->css, $m, PREG_UNMATCHED_AS_NULL, $from)) {
            $this->fail(__('url() noto\'g\'ri yozilgan.'), $from);
        }
        $url = trim($m[1] ?? $m[2] ?? $m[3] ?? '');
        if (! preg_match('~^(https://|/|#|data:(image|font)/)~i', $url)) {
            $this->fail(__('url() ichida /uploads/... yoki https://... manzil yozing.'), $from);
        }
        $this->at += strlen($m[0]);

        return '("'.str_replace(['<', '"'], ['%3C', '%22'], $url).'")';
    }

    private function fail(string $message, int $at): never
    {
        throw new CssError(__(':value-qator', ['value' => substr_count($this->css, "\n", 0, min($at, strlen($this->css))) + 1]).': '.$message);
    }
}
