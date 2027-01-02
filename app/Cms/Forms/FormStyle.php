<?php

namespace App\Cms\Forms;

use App\Cms\Theme\Site;

/**
 * Forma ko'rinishi. Rang tanlanmasa, temaniki ishlaydi va och/to'q rejimga o'zi moslashadi.
 * Matn va maydon ranglari faqat forma o'z foniga ega bo'lganda qo'llanadi: aks holda ular boshqa rejimda o'qilmay qolardi.
 * O'qib bo'lmaydigan rang saytda o'qiladigan darajagacha to'g'rilanadi (WCAG AA: matn 4.5, chegara 3).
 */
class FormStyle
{
    public const COLORS = ['accent', 'background', 'text', 'field', 'border'];

    public const CHOICES = [
        'fields' => ['outline', 'filled', 'line'], 'size' => ['m', 's', 'l'], 'gap' => ['m', 's', 'l'], 'labels' => ['top', 'left'],
        'padding' => ['none', 's', 'm', 'l'], 'button' => ['auto', 'full'], 'align' => ['left', 'center', 'right'], 'progress' => ['numbers', 'bar', 'text'],
    ];

    public const PRESETS = [
        'site' => [],
        'card' => ['frame' => true, 'shadow' => true, 'padding' => 'l', 'radius' => 12],
        'filled' => ['fields' => 'filled', 'radius' => 12, 'button' => 'full'],
        'line' => ['fields' => 'line', 'radius' => 0, 'gap' => 'l', 'progress' => 'text'],
        'soft' => ['background' => '#eef5fe', 'accent' => '#2a6ac6', 'field' => '#ffffff', 'padding' => 'l', 'radius' => 12],
        'dark' => ['background' => '#081d54', 'accent' => '#3e87e5', 'padding' => 'l', 'radius' => 12, 'progress' => 'bar'],
    ];

    /** @return array<string, string> */
    public static function presetNames(): array
    {
        return ['site' => __('Sayt uslubi'), 'card' => __('Kartochka'), 'filled' => __('To\'ldirilgan'), 'line' => __('Chiziqli'), 'soft' => __('Och fon'), 'dark' => __('To\'q fon')];
    }

    /** CSS kodida ishlatiladigan nomlar va ularni bosganda yoziladigan namuna. @return list<array{name: string, text: string, code: string}> */
    public static function hooks(): array
    {
        $rows = [
            ['.cms-form', __('Forma'), "  --cf-accent: #2a6ac6;\n  --cf-radius: 12px;\n  --cf-gap: 20px;\n  padding: 24px;"], ['.cf-label', __('Maydon nomi'), '  font-weight: 600;'],
            ['.cf-control input, .cf-control textarea, .cf-control select', __('Maydonlar'), "  border: 2px solid var(--cf-border);\n  background: var(--cf-field);"], ['.cf-control input:focus', __('Tanlangan maydon'), '  border-color: var(--cf-accent);'],
            ['.cf-button', __('Tugma'), "  border-radius: 999px;\n  text-transform: uppercase;"], ['.cf-button:hover', __('Tugma ustida'), '  transform: translateY(-2px);'], ['.cf-back', __('Orqaga tugmasi'), '  opacity: .8;'],
            ['.cf-choice', __('Variant'), "  padding: 12px;\n  border: 1px solid var(--cf-border);"], ['.cf-help', __('Izoh'), '  font-size: 14px;'], ['.cf-error', __('Xato'), '  color: var(--cf-bad);'],
            ['.cf-progress', __('Bosqichlar ko\'rinishi'), '  margin-bottom: 32px;'], ['.cf-title', __('Bosqich nomi'), '  font-size: 24px;'], ['.cf-status', __('Rahmat xabari'), '  text-align: center;'],
            ['@container (max-width: 500px)', __('Telefon'), '  .cf-button { width: 100%; }'],
        ];

        return array_map(fn (array $r) => ['name' => $r[0], 'text' => $r[1], 'code' => $r[0]." {\n".$r[2]."\n}\n"], $rows);
    }

    /** @return array<string, mixed> */
    public static function clean(array $style): array
    {
        $out = [];
        foreach (self::COLORS as $key) {
            $out[$key] = is_string($style[$key] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', $style[$key]) ? strtolower($style[$key]) : '';
        }
        foreach (self::CHOICES as $key => $allowed) {
            $out[$key] = in_array($style[$key] ?? null, $allowed, true) ? $style[$key] : $allowed[0];
        }
        $out['radius'] = is_numeric($style['radius'] ?? null) ? min(28, max(0, (int) $style['radius'])) : null;
        $out['frame'] = ! empty($style['frame']);
        $out['shadow'] = ! empty($style['shadow']);
        $out['css'] = is_string($style['css'] ?? null) && trim($style['css']) !== '' ? $style['css'] : '';

        $out['parts'] = FormParts::clean($style['parts'] ?? []);

        return $out;
    }

    /** @return array<string, string> CSS o'zgaruvchilari */
    public static function variables(array $style, Site $site): array
    {
        $s = static::clean($style);
        $vars = $s['radius'] === null ? [] : ['radius' => $s['radius'].'px'];
        $accent = $s['accent'];
        if ($bg = $s['background']) {
            $accent = static::legible($accent ?: $site->color('primary', '#2a6ac6'), $bg, 3);
            $text = static::legible($s['text'] ?: Site::readable($bg), $bg);
            $field = $s['field'] ?: static::mix($bg, '#ffffff', static::contrast('#ffffff', $bg) > 4.5 ? .08 : .7);
            $vars += [
                'bg' => $bg, 'text' => $text, 'muted' => static::legible(static::mix($text, $bg, .3), $bg), 'field' => $field, 'field-text' => static::legible($text, $field),
                'placeholder' => static::legible(static::mix(static::legible($text, $field), $field, .35), $field),
                'border' => static::legible($s['border'] ?: static::mix($text, $bg, .5), $bg, 3), 'bad' => static::legible('#c0392b', $bg), 'ok' => static::legible('#1d7d4f', $bg),
            ];
        }
        if ($accent) {
            $vars += ['accent' => $accent, 'on-accent' => static::contrast('#ffffff', $accent) >= 4.5 ? '#ffffff' : static::legible(Site::readable($accent), $accent)];
        }

        return $vars;
    }

    public static function inline(array $style, Site $site): string
    {
        $css = '';
        foreach (static::variables($style, $site) as $name => $value) {
            $css .= "--cf-{$name}:{$value};";
        }

        $bg = static::clean($style)['background'];

        return $css.($bg !== '' ? 'color-scheme:'.(static::contrast('#ffffff', $bg) > 4.5 ? 'dark' : 'light') : '');
    }

    /** @return array<string, string> Tanlangan rang o'qilmasa, saytda chiqadigan to'g'rilangani */
    public static function corrections(array $style, Site $site): array
    {
        $s = static::clean($style);
        $vars = static::variables($s, $site);

        return array_filter(array_intersect_key($vars, array_flip(['accent', 'text', 'border'])), fn (string $v, string $k) => $s[$k] !== '' && $s[$k] !== $v, ARRAY_FILTER_USE_BOTH);
    }

    public static function contrast(string $a, string $b): float
    {
        [$x, $y] = [static::luminance($a), static::luminance($b)];

        return (max($x, $y) + .05) / (min($x, $y) + .05);
    }

    private static function luminance(string $hex): float
    {
        $sum = 0;
        foreach ([.2126, .7152, .0722] as $i => $weight) {
            $c = hexdec(substr($hex, 1 + $i * 2, 2)) / 255;
            $sum += $weight * ($c <= .03928 ? $c / 12.92 : (($c + .055) / 1.055) ** 2.4);
        }

        return $sum;
    }

    /** Rangni fonda o'qiladigan bo'lguncha qora yoki oqqa yaqinlashtiradi. */
    public static function legible(string $color, string $on, float $ratio = 4.5): string
    {
        $pole = static::contrast('#ffffff', $on) > static::contrast('#000000', $on) ? '#ffffff' : '#000000';
        for ($step = 0; $step <= 20; $step++) {
            $try = static::mix($color, $pole, $step / 20);
            if (static::contrast($try, $on) >= $ratio) {
                return $try;
            }
        }

        return $pole;
    }

    private static function mix(string $a, string $b, float $share): string
    {
        $out = '#';
        foreach ([1, 3, 5] as $i) {
            $out .= str_pad(dechex((int) round(hexdec(substr($a, $i, 2)) * (1 - $share) + hexdec(substr($b, $i, 2)) * $share)), 2, '0', STR_PAD_LEFT);
        }

        return $out;
    }
}
