<?php

namespace App\Cms\Theme;

use App\Cms\Settings;

/**
 * Butun saytga qo'shiladigan o'z CSS va HTML kodi. Tayyor sahifaga qo'yiladi, shuning uchun har qanday temada ishlaydi.
 * Panelga hech qachon qo'shilmaydi: xato kod bo'lsa ham, uni tuzatish uchun panel ochiladi.
 */
class SiteCode
{
    public const CSS = 'code.css';

    /** Joylari: sozlama kaliti => */
    public const HTML = ['head' => 'code.head', 'body' => 'code.body', 'footer' => 'code.footer'];

    public const MAX = 60000;

    /** @param bool $scripts Ko'rib chiqishda HTML kod qo'shilmaydi: hisoblagichlar admin kirishini sanamasin */
    public static function apply(string $html, bool $scripts = true): string
    {
        $head = stripos($html, '</head>');
        if ($head === false) {
            return $html;
        }
        $get = fn (string $place) => $scripts ? trim((string) Settings::get(self::HTML[$place])) : '';
        $css = trim((string) Settings::get(self::CSS));
        // "</" CSS matni ichida <\/ bilan bir xil, lekin <style> tegini yopib qo'ymaydi
        $top = ($scripts ? Tracking::html(app()->getLocale()) : '').($get('head') !== '' ? $get('head')."\n" : '').($css !== '' ? '<style id="site-css">'.str_replace('</', '<\/', $css)."</style>\n" : '');
        $footer = $get('footer');
        if ($footer !== '' && ($end = strripos($html, '</body>')) !== false) {
            $html = substr_replace($html, $footer."\n", $end, 0);
        }
        $body = $get('body');
        if ($body !== '' && preg_match('/<body\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE, $head)) {
            $html = substr_replace($html, "\n".$body, $m[0][1] + strlen($m[0][0]), 0);
        }

        return substr_replace($html, $top, $head, 0);
    }

    /** Yopilmagan qavs, izoh yoki qo'shtirnoq undan keyingi hamma qoidani o'chirib qo'yadi, shuning uchun saqlanmaydi. */
    public static function cssError(string $css): ?string
    {
        if (preg_match('~</?style\b~i', $css)) {
            return __('Bu yerga faqat CSS yoziladi, HTML emas.');
        }
        $line = fn (int $at) => __(':value-qator', ['value' => substr_count($css, "\n", 0, $at) + 1]).': ';
        $open = [];
        for ($at = 0, $size = strlen($css); $at < $size;) {
            $c = $css[$at];
            if (substr($css, $at, 2) === '/*') {
                $end = strpos($css, '*/', $at + 2);
                if ($end === false) {
                    return $line($at).__('Izoh yopilmagan: */ yetishmaydi.');
                }
                $at = $end + 2;
            } elseif ($c === '"' || $c === "'") {
                if (! preg_match('/\G'.$c.'(?:[^'.$c.'\\\\\r\n]|\\\\.)*+'.$c.'/s', $css, $m, 0, $at)) {
                    return $line($at).__('Qo\'shtirnoq yopilmagan.');
                }
                $at += strlen($m[0]);
            } elseif ($c === '\\') {
                $at += 2;
            } elseif ($c === '(' && preg_match('/url$/i', substr($css, max(0, $at - 3), 3)) && preg_match('/\G\(\s*[^"\'\s)][^)]*\)/', $css, $m, 0, $at)) {
                $at += strlen($m[0]); // qo'shtirnoqsiz manzil ichidagi belgilar sanalmaydi
            } else {
                if (str_contains('({[', $c)) {
                    $open[] = [['(' => ')', '{' => '}', '[' => ']'][$c], $at];
                } elseif (str_contains(')}]', $c)) {
                    $last = array_pop($open);
                    if (! $last) {
                        return $line($at).__('Ortiqcha :value belgisi.', ['value' => $c]);
                    }
                    if ($last[0] !== $c) {
                        return $line($last[1]).__(':value belgisi yetishmaydi.', ['value' => $last[0]]);
                    }
                }
                $at++;
            }
        }

        return $open ? $line(end($open)[1]).__(':value belgisi yetishmaydi.', ['value' => end($open)[0]]) : null;
    }

    /** Yopilmagan teg yoki izoh sahifaning qolgan qismini yutib yuboradi. */
    public static function htmlError(string $html): ?string
    {
        for ($at = 0; preg_match('/<!--|<(script|style|noscript|template|textarea|title|iframe)\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE, $at);) {
            $close = isset($m[1]) ? '</'.strtolower($m[1][0]).'>' : '-->';
            $from = $m[0][1] + strlen($m[0][0]);
            $found = isset($m[1]) ? (preg_match('~</'.$m[1][0].'\s*>~i', $html, $e, PREG_OFFSET_CAPTURE, $from) ? $e[0][1] + strlen($e[0][0]) : false) : strpos($html, '-->', $from);
            if ($found === false) {
                return __(':value-qator', ['value' => substr_count($html, "\n", 0, $m[0][1]) + 1]).': '.__(':value belgisi yetishmaydi.', ['value' => $close]);
            }
            $at = $found;
        }

        return preg_match('~</?(html|head|body)\b~i', $html) ? __('<html>, <head> va <body> teglarisiz yozing.') : null;
    }
}
