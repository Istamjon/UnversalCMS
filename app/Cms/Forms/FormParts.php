<?php

namespace App\Cms\Forms;

/**
 * Formaning har elementiga alohida uslub: {"button": {"base": {"color": "#fff"}, "hover": {...}, "css": "..."}, "phone/input": {...}}.
 * Kalit: element nomi (hammasi) yoki "maydon kodi/element" (faqat shu maydon). Umumiy CSS kod bularning hammasidan ustun turadi.
 */
class FormParts
{
    public const STATES = ['base', 'hover', 'focus', 'phone', 'dark'];

    public const FONTS = ['system' => 'system-ui,sans-serif', 'arial' => 'Arial,Helvetica,sans-serif', 'verdana' => 'Verdana,Geneva,sans-serif', 'georgia' => 'Georgia,serif', 'times' => '"Times New Roman",Times,serif', 'mono' => 'ui-monospace,Consolas,monospace'];

    public const SHADOWS = ['none' => 'none', 's' => '0 1px 3px rgb(8 20 50/.2)', 'm' => '0 6px 18px -6px rgb(8 20 50/.3)', 'l' => '0 18px 44px -14px rgb(8 20 50/.4)'];

    private const TEXT = ['color', 'font', 'size', 'weight', 'italic', 'align', 'case', 'spacing'];

    private const BOX = ['background', 'border', 'line', 'edge', 'radius', 'shadow', 'pad-y', 'pad-x'];

    private const ROOM = ['top', 'bottom'];

    /** Element: selektor, xossalar, holatlar. */
    private const PARTS = [
        'form' => ['', ['font', 'size', 'width', 'place', 'border', 'line', 'edge', 'radius', 'shadow', 'pad-y', 'pad-x', 'top', 'bottom'], ['phone', 'dark']],
        'field' => ['.cf-field', [...self::BOX, ...self::ROOM], ['hover', 'phone', 'dark']],
        'label' => ['.cf-label', [...self::TEXT, ...self::BOX, ...self::ROOM], ['phone', 'dark']],
        'input' => [':where(.cf-control)>:is(input,textarea,select)', [...self::TEXT, 'hint', ...self::BOX, 'height'], ['hover', 'focus', 'phone', 'dark']],
        'choice' => ['.cf-choice', [...self::TEXT, 'accent', ...self::BOX, ...self::ROOM], ['hover', 'phone', 'dark']],
        'help' => ['.cf-help', [...self::TEXT, ...self::BOX, ...self::ROOM], ['phone', 'dark']],
        'note' => ['.cf-note', [...self::TEXT, ...self::BOX, ...self::ROOM], ['phone', 'dark']],
        'progress' => ['.cf-progress', [...self::TEXT, 'accent', ...self::BOX, ...self::ROOM], ['phone', 'dark']],
        'title' => ['.cf-title', [...self::TEXT, ...self::BOX, ...self::ROOM], ['phone', 'dark']],
        'button' => ['.cf-button:where(:not(.cf-back))', [...self::TEXT, ...self::BOX, 'height', ...self::ROOM], ['hover', 'focus', 'phone', 'dark']],
        'back' => ['.cf-back', [...self::TEXT, ...self::BOX, 'height', ...self::ROOM], ['hover', 'focus', 'phone', 'dark']],
        'status' => ['.cf-status', [...self::TEXT, ...self::BOX, ...self::ROOM], ['phone', 'dark']],
    ];

    /** Bitta maydonning o'ziga berilishi mumkin bo'lgan elementlar. */
    private const OWN = ['field', 'label', 'input', 'choice', 'help', 'note'];

    /** @return array<string, array{text: string, props: list<string>, states: list<string>}> */
    public static function parts(): array
    {
        $names = [
            'form' => __('Forma'), 'field' => __('Maydon qutisi'), 'label' => __('Maydon nomi'), 'input' => __('Yozish joyi'), 'choice' => __('Variant'), 'help' => __('Maydon izohi'), 'note' => __('Izoh matni'),
            'progress' => __('Bosqichlar ko\'rinishi'), 'title' => __('Bosqich nomi'), 'button' => __('Tugma'), 'back' => __('Orqaga tugmasi'), 'status' => __('Rahmat xabari'),
        ];

        $out = [];
        foreach (self::PARTS as $key => [, $props, $states]) {
            $out[$key] = ['text' => $names[$key], 'props' => $props, 'states' => ['base', ...$states]];
        }

        return $out;
    }

    /** @return array<string, array<string, mixed>> Panel uchun: guruh, tur va chegaralar */
    public static function props(): array
    {
        $px = fn (string $group, string $text, int $min, int $max, float $step = 1) => ['group' => $group, 'text' => $text, 'type' => 'px', 'min' => $min, 'max' => $max, 'step' => $step];
        $colour = fn (string $group, string $text) => ['group' => $group, 'text' => $text, 'type' => 'colour'];
        $pick = fn (string $group, string $text, array $options) => ['group' => $group, 'text' => $text, 'type' => 'pick', 'options' => $options];

        return [
            'color' => $colour('text', __('Rang')), 'hint' => $colour('text', __('Namuna rangi')), 'accent' => $colour('text', __('Belgi rangi')),
            'font' => $pick('text', __('Shrift'), ['system' => 'System', 'arial' => 'Arial', 'verdana' => 'Verdana', 'georgia' => 'Georgia', 'times' => 'Times New Roman', 'mono' => 'Monospace']),
            'size' => $px('text', __('O\'lcham'), 8, 72),
            'weight' => $pick('text', __('Qalinligi'), ['300' => __('Yupqa'), '400' => __('Oddiy'), '500' => __('O\'rta'), '600' => __('Yarim qalin'), '700' => __('Qalin'), '900' => __('Juda qalin')]),
            'italic' => $pick('text', __('Qiyaligi'), ['normal' => __('To\'g\'ri'), 'italic' => __('Qiya')]),
            'align' => $pick('text', __('Tekislash'), ['left' => __('Chapda'), 'center' => __('O\'rtada'), 'right' => __('O\'ngda')]),
            'case' => $pick('text', __('Harflar'), ['none' => __('Yozilgandek'), 'uppercase' => __('KATTA'), 'lowercase' => __('kichik'), 'capitalize' => __('Bosh Harf')]),
            'spacing' => $px('text', __('Harf oralig\'i'), -3, 12, .5),
            'background' => $colour('box', __('Fon')), 'edge' => $colour('box', __('Chegara rangi')),
            'border' => $px('box', __('Chegara'), 0, 12), 'line' => $pick('box', __('Chegara turi'), ['solid' => __('Chiziq'), 'dashed' => __('Uzuq'), 'dotted' => __('Nuqtali')]),
            'radius' => $px('box', __('Burchaklar'), 0, 60), 'shadow' => $pick('box', __('Soya'), ['none' => __('Yo\'q'), 's' => __('Kichik'), 'm' => __('O\'rta'), 'l' => __('Katta')]),
            'width' => $px('room', __('Eng katta kenglik'), 240, 1400, 10), 'place' => $pick('room', __('Joyi'), ['left' => __('Chapda'), 'center' => __('O\'rtada'), 'right' => __('O\'ngda')]),
            'height' => $px('room', __('Balandligi'), 24, 120),
            'pad-y' => $px('room', __('Ichki, tepa-past'), 0, 120), 'pad-x' => $px('room', __('Ichki, yon'), 0, 120), 'top' => $px('room', __('Tashqi, tepa'), -40, 160), 'bottom' => $px('room', __('Tashqi, past'), -40, 160),
        ];
    }

    /**
     * @param  list<string>  $keys  formadagi maydon kodlari
     * @return array<string, array<string, mixed>>
     */
    public static function clean(mixed $parts, ?array $keys = null): array
    {
        $out = [];
        $rules = static::props();
        foreach (is_array($parts) ? $parts : [] as $target => $look) {
            [$field, $part] = static::split((string) $target);
            if (! is_array($look) || ! isset(self::PARTS[$part]) || ($field !== '' && (! in_array($part, self::OWN, true) || ($keys !== null && ! in_array($field, $keys, true))))) {
                continue;
            }
            $clean = [];
            foreach (['base', ...self::PARTS[$part][2]] as $state) {
                foreach (self::PARTS[$part][1] as $prop) {
                    $value = static::value($rules[$prop], $look[$state][$prop] ?? null);
                    if ($value !== null) {
                        $clean[$state][$prop] = $value;
                    }
                }
            }
            if (is_string($look['css'] ?? null) && trim($look['css']) !== '') {
                $clean['css'] = $look['css'];
            }
            if ($clean) {
                $out[$target] = $clean;
            }
        }

        return $out;
    }

    private static function value(array $rule, mixed $value): string|int|float|null
    {
        if (! is_scalar($value) || is_bool($value) || $value === '') {
            return null;
        }

        return match ($rule['type']) {
            'colour' => preg_match('/^(#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})|transparent)$/iD', (string) $value) ? strtolower((string) $value) : null,
            'px' => is_numeric($value) ? min($rule['max'], max($rule['min'], round($value * 2) / 2 == (int) $value ? (int) $value : round($value * 2) / 2)) : null,
            default => isset($rule['options'][$value]) ? (string) $value : null,
        };
    }

    /** @return array{0: string, 1: string} maydon kodi (umumiy bo'lsa bo'sh) va element */
    private static function split(string $target): array
    {
        return preg_match('~^([a-z][a-z0-9_]{0,39})/([a-z]+)$~D', $target, $m) ? [$m[1], $m[2]] : ['', $target];
    }

    /**
     * @param  string  $code  umumiy CSS kod: undagi animatsiya nomlari element kodida ham ishlaydi
     * @param  string  $force  "element|holat": panelda shu holat sichqonchasiz ko'rinib turadi
     * @return array{css: string, errors: array<string, string>}
     */
    public static function compile(array $parts, string $key, string $code = '', string $force = ''): array
    {
        $css = '';
        $errors = [];
        $parts = static::clean($parts);
        // Avval umumiy, keyin bitta maydonniki: kuchi teng, oxirgisi ishlaydi
        $order = array_flip(array_keys(self::PARTS));
        uksort($parts, fn ($a, $b) => [static::split($a)[0] !== '', $order[static::split($a)[1]], $a] <=> [static::split($b)[0] !== '', $order[static::split($b)[1]], $b]);
        foreach ($parts as $target => $look) {
            [$field, $part] = static::split($target);
            $at = static::selector($key, $field, $part);
            $css .= static::rule($at, $part, $look['base'] ?? []);
            foreach (['hover' => ':hover', 'focus' => $part === 'input' ? ':focus' : ':focus-visible'] as $state => $pseudo) {
                $css .= static::rule($at.':where('.$pseudo.')', $part, $look[$state] ?? [], $state);
            }
            if ($phone = static::rule($at, $part, $look['phone'] ?? [])) {
                $css .= '@media(max-width:640px){'.$phone.'}';
            }
            if ($dark = $look['dark'] ?? []) {
                $css .= static::rule(':where(:root[data-scheme=dark]) '.$at, $part, $dark).'@media(prefers-color-scheme:dark){'.static::rule(':where(:root:not([data-scheme=light])) '.$at, $part, $dark).'}';
            }
            if (isset($look['css'])) {
                ['css' => $own, 'error' => $error] = FormCss::body($look['css'], $at, $key, $code);
                $css .= $own;
                if ($error) {
                    $errors['part:'.$target] = $error;
                }
            }
            if ($force === $target.'|hover' || $force === $target.'|focus') {
                $state = substr($force, strlen($target) + 1);
                $css .= static::rule($at, $part, $look[$state] ?? [], $state);
            }
        }

        return ['css' => $css, 'errors' => $errors];
    }

    private static function selector(string $key, string $field, string $part): string
    {
        $root = FormCss::root($key);
        $css = self::PARTS[$part][0];
        if ($field === '') {
            return $css === '' ? $root : $root.' '.$css;
        }
        $own = ':where([data-field="'.$field.'"])';

        return in_array($part, ['field', 'note'], true) ? $root.' '.$css.$own : $root.' '.$own.' '.$css;
    }

    private static function rule(string $at, string $part, array $look, string $state = ''): string
    {
        $css = $state === 'hover' && isset($look['background']) && in_array($part, ['button', 'back'], true) ? 'filter:none;' : '';
        // form.css bu ikkisining oralig'ini !important bilan belgilaydi
        $firm = in_array($part, ['title', 'status'], true) ? '!important' : '';
        if (($look['border'] ?? 0) > 0 && ! isset($look['line'])) {
            $css .= 'border-style:solid;';
        }
        foreach ($look as $prop => $v) {
            $css .= match ($prop) {
                'color' => "color:{$v};", 'accent' => "--cf-accent:{$v};", 'font' => 'font-family:'.self::FONTS[$v].';', 'size' => "font-size:{$v}px;", 'weight' => "font-weight:{$v};", 'italic' => "font-style:{$v};",
                'align' => "text-align:{$v};".(in_array($part, ['button', 'back', 'choice'], true) ? 'justify-content:'.$v.';' : ''), 'case' => "text-transform:{$v};", 'spacing' => "letter-spacing:{$v}px;",
                'background' => "background-color:{$v};", 'edge' => "border-color:{$v};", 'border' => "border-width:{$v}px;", 'line' => "border-style:{$v};", 'radius' => "border-radius:{$v}px;", 'shadow' => 'box-shadow:'.self::SHADOWS[$v].';',
                'width' => "max-width:{$v}px;", 'place' => 'margin-inline:'.['left' => '0 auto', 'center' => 'auto', 'right' => 'auto 0'][$v].';', 'height' => "min-height:{$v}px;",
                'pad-y' => "padding-block:{$v}px;", 'pad-x' => "padding-inline:{$v}px;", 'top' => "margin-top:{$v}px{$firm};", 'bottom' => "margin-bottom:{$v}px{$firm};",
                default => '',
            };
        }

        return ($css === '' ? '' : $at.'{'.$css.'}').(isset($look['hint']) ? $at.'::placeholder{color:'.$look['hint'].'}' : '');
    }
}
