<?php

namespace App\Cms\Forms;

use App\Cms\Languages;
use App\Cms\Menus;
use App\Models\Form;
use Illuminate\Support\Facades\Crypt;

/**
 * Forma tuzilishi: maydon turlari, tayyor shablonlar va saqlashdan oldingi tekshiruv.
 * steps: [{title, fields: [{key, type, span, required, label, placeholder, help, options, link, min, max}]}].
 * Matnlar til bo'yicha saqlanadi: {"uz": "...", "ru": "..."}. span: 12 ustunli to'rdagi kenglik.
 */
class FormSchema
{
    public const STANDARD = 'contact';

    public const TYPES = ['name', 'email', 'tel', 'text', 'textarea', 'number', 'date', 'select', 'radio', 'checks', 'consent', 'file', 'note'];

    public const CHOICES = ['select', 'radio', 'checks'];

    public const SPANS = [12, 8, 6, 4, 3];

    public const MAX_STEPS = 10;

    public const MAX_FIELDS = 60;

    public const MAX_OPTIONS = 50;

    /** Formaning o'zi yuboradigan xizmat maydonlari. */
    private const RESERVED = ['website', 'locale', 'page', 'step'];

    /** Yangi maydonning boshlang'ich matni: uz, ru, en. */
    private const TEXTS = [
        'name' => ['Ismingiz', 'Ваше имя', 'Your name'],
        'email' => ['Email', 'Email', 'Email'],
        'tel' => ['Telefon', 'Телефон', 'Phone'],
        'text' => ['Matn', 'Текст', 'Text'],
        'textarea' => ['Xabar', 'Сообщение', 'Message'],
        'number' => ['Soni', 'Количество', 'Number'],
        'date' => ['Sana', 'Дата', 'Date'],
        'select' => ['Tanlang', 'Выберите', 'Choose one'],
        'radio' => ['Bittasini tanlang', 'Выберите один вариант', 'Choose one'],
        'checks' => ['Keraklilarini belgilang', 'Отметьте нужное', 'Choose all that apply'],
        'consent' => ['Shaxsiy ma\'lumotlarim qayta ishlanishiga roziman', 'Согласен на обработку персональных данных', 'I agree to the processing of my personal data'],
        'file' => ['Fayl', 'Файл', 'File'],
        'note' => ['Izoh matni', 'Текст пояснения', 'Note text'],
    ];

    /** @return array<string, string> */
    public static function types(): array
    {
        return [
            'name' => __('Ism'), 'email' => __('Email'), 'tel' => __('Telefon'), 'text' => __('Qisqa matn'), 'textarea' => __('Uzun matn'), 'number' => __('Raqam'),
            'date' => __('Sana'), 'select' => __('Ro\'yxat'), 'radio' => __('Bitta tanlov'), 'checks' => __('Bir nechta tanlov'), 'consent' => __('Rozilik'), 'file' => __('Fayl'), 'note' => __('Izoh'),
        ];
    }

    /** @return array<string, string> */
    public static function templates(): array
    {
        return ['contact' => __('Aloqa'), 'callback' => __('Qo\'ng\'iroq so\'rash'), 'project' => __('Loyiha so\'rovi, 3 bosqich'), 'resume' => __('Ishga ariza, rezyume bilan'), 'blank' => __('Bo\'sh')];
    }

    /** @return array{steps: list<array<string, mixed>>, settings: array<string, mixed>} */
    public static function template(string $name): array
    {
        $f = fn (string $key, string $type, int $span = 12, bool $required = false, ?array $label = null, array $options = []) => [
            ...static::blank($type, $key), 'span' => $span, 'required' => $required, ...($label ? ['label' => static::text($label)] : []),
            'options' => array_map(fn (array $o, int $i) => ['key' => 'o'.($i + 1), 'label' => static::text($o)], $options, array_keys($options)),
        ];
        $step = fn (array $title, array $fields) => ['title' => static::text($title), 'fields' => $fields];
        $contacts = [$f('name', 'name', 12, true), $f('phone', 'tel', 6), $f('email', 'email', 6)];

        return match ($name) {
            'contact' => ['steps' => [$step([], [...$contacts, $f('message', 'textarea', 12, true)])], 'settings' => ['contact_any' => true]],
            'callback' => ['steps' => [$step([], [$f('name', 'name', 6, true), $f('phone', 'tel', 6, true)])], 'settings' => ['button' => static::text(['Qo\'ng\'iroq kutaman', 'Жду звонка', 'Call me back'])]],
            'project' => ['steps' => [
                $step(['Loyiha', 'Проект', 'Project'], [
                    $f('service', 'radio', 12, true, ['Qaysi xizmat kerak?', 'Какая услуга нужна?', 'Which service do you need?'], [['Yangi loyiha', 'Новый проект', 'New project'], ['Mavjudini yaxshilash', 'Доработка существующего', 'Improving an existing one'], ['Maslahat', 'Консультация', 'Consultation']]),
                    $f('about', 'textarea', 12, false, ['Qisqacha yozing', 'Опишите кратко', 'Describe it briefly']),
                ]),
                $step(['Muddat', 'Сроки', 'Timing'], [
                    $f('start', 'date', 6, false, ['Qachon boshlaymiz?', 'Когда начать?', 'When do we start?']),
                    $f('budget', 'text', 6, false, ['Byudjet', 'Бюджет', 'Budget']),
                ]),
                $step(['Aloqa', 'Контакты', 'Contacts'], [...$contacts, $f('consent', 'consent', 12, true)]),
            ], 'settings' => ['contact_any' => true]],
            'resume' => ['steps' => [$step([], [
                ...$contacts, [...$f('resume', 'file', 12, true, ['Rezyume', 'Резюме', 'Resume']), 'accept' => ['document']],
                $f('message', 'textarea', 12, false, ['O\'zingiz haqingizda', 'О себе', 'About you']), $f('consent', 'consent', 12, true),
            ])], 'settings' => ['contact_any' => true, 'button' => static::text(['Ariza yuborish', 'Отправить заявку', 'Apply'])]],
            default => ['steps' => [$step([], [])], 'settings' => []],
        };
    }

    /** @return array<string, mixed> */
    public static function blank(string $type, string $key = ''): array
    {
        $choices = in_array($type, self::CHOICES, true);

        return [
            'key' => $key, 'type' => $type, 'span' => 12, 'required' => $type === 'consent', 'label' => static::text(self::TEXTS[$type]), 'placeholder' => [], 'help' => [], 'link' => [],
            'options' => $choices ? [['key' => 'o1', 'label' => static::text(['Birinchi', 'Первый', 'First'])], ['key' => 'o2', 'label' => static::text(['Ikkinchi', 'Второй', 'Second'])]] : [],
            'min' => null, 'max' => null, ...($type === 'file' ? ['accept' => ['document', 'image'], 'size' => 10, 'count' => 1] : []),
        ];
    }

    /** @return array<string, string> */
    private static function text(array $words): array
    {
        return $words ? array_combine(['uz', 'ru', 'en'], $words) : [];
    }

    /** So'ralgan tildagi matn, bo'lmasa asosiy tildagisi, u ham bo'lmasa birinchi yozilgani. */
    public static function say(mixed $text, string $locale): string
    {
        $text = array_filter((array) $text, fn ($v) => is_string($v) && trim($v) !== '');

        return trim((string) ($text[$locale] ?? $text[Languages::default()] ?? reset($text) ?: ''));
    }

    /** Muharrir uchun: bo'sh matnlar brauzerga massiv emas, obyekt bo'lib boradi. @return array<string, mixed> */
    public static function describe(Form $form): array
    {
        $texts = fn (array $row, array $keys) => [...$row, ...array_map(fn ($k) => (object) ($row[$k] ?? []), array_combine($keys, $keys))];

        return [
            'steps' => array_map(fn (array $step) => [
                ...$texts($step, ['title']),
                'fields' => array_map(fn (array $f) => [
                    ...$texts($f + static::blank($f['type']), ['label', 'placeholder', 'help', 'link']),
                    'options' => array_map(fn (array $o) => $texts($o, ['label']), $f['options'] ?? []),
                ], $step['fields']),
            ], $form->steps ?? []) ?: [['title' => (object) [], 'fields' => []]],
            'settings' => $texts([...($form->settings ?? []) + ['contact_any' => false, 'recipients' => ''], 'telegram' => static::describeTelegram($form)], ['button', 'success', 'redirect']),
            'style' => static::describeStyle($form),
        ];
    }

    /** @return array<string, mixed> */
    private static function describeStyle(Form $form): array
    {
        $style = FormStyle::clean($form->style ?? []);
        $style['parts'] = (object) array_map(fn (array $look) => (object) $look, $style['parts']);

        return $style;
    }

    /** Token brauzerga bormaydi, faqat saqlangani aytiladi. */
    private static function describeTelegram(Form $form): array
    {
        $t = (array) ($form->settings['telegram'] ?? []);

        return ['on' => ($t['on'] ?? true) !== false, 'token' => '', 'saved' => ($t['token'] ?? '') !== '', 'chats' => $t['chats'] ?? '', 'template' => $t['template'] ?? ''];
    }

    /**
     * Brauzerdan kelgan tuzilishni saqlanadigan shaklga keltiradi.
     *
     * @param  Form|null  $old  saqlangan forma: undagi bot tokeni yangisi yozilmasa qoladi
     * @return array{0: array{steps: list<array<string, mixed>>, settings: array<string, mixed>, style: array<string, mixed>}, 1: array<string, string>} forma va xatolar
     */
    public static function clean(array $data, ?Form $old = null): array
    {
        $errors = [];
        $steps = [];
        $used = [];
        $raw = array_slice(array_values(array_filter((array) ($data['steps'] ?? []), 'is_array')), 0, self::MAX_STEPS);
        foreach ($raw as $i => $step) {
            $fields = [];
            foreach (array_filter((array) ($step['fields'] ?? []), 'is_array') as $field) {
                if (in_array($field['type'] ?? null, self::TYPES, true) && count($used) < self::MAX_FIELDS) {
                    $fields[] = static::cleanField($field, $used, $errors);
                }
            }
            if (! $fields) {
                $errors['step-'.$i] = count($raw) > 1 ? __('Bosqich bo\'sh. Maydon qo\'shing yoki uni olib tashlang.') : __('Kamida bitta maydon qo\'shing.');
            }
            $steps[] = ['title' => static::cleanText($step['title'] ?? null, 120), 'fields' => $fields];
        }
        if (! $steps) {
            $errors['step-0'] = __('Kamida bitta maydon qo\'shing.');
        }

        $style = FormStyle::clean((array) ($data['style'] ?? []));
        if ($error = FormCss::compile($style['css'], $old->key ?? 'x')['error']) {
            $errors['css'] = $error;
        }
        $style['parts'] = FormParts::clean($style['parts'], $used);
        $errors += FormParts::compile($style['parts'], $old->key ?? 'x', $style['css'])['errors'];

        return [['steps' => $steps, 'settings' => static::cleanSettings((array) ($data['settings'] ?? []), $errors, $old), 'style' => $style], $errors];
    }

    private static function cleanField(array $field, array &$used, array &$errors): array
    {
        $type = $field['type'];
        $key = is_string($field['key'] ?? null) ? $field['key'] : '';
        if (! preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key) || in_array($key, self::RESERVED, true) || in_array($key, $used, true)) {
            for ($n = 1; in_array($key = $type.'_'.$n, $used, true); $n++);
        }
        $used[] = $key;
        $label = static::cleanText($field['label'] ?? null, $type === 'note' ? 1000 : 300);
        if (! $label) {
            $errors[$key] = $type === 'note' ? __('Izoh matnini yozing.') : __('Maydon nomini yozing.');
        }
        $options = [];
        if (in_array($type, self::CHOICES, true)) {
            foreach (array_slice(array_filter((array) ($field['options'] ?? []), 'is_array'), 0, self::MAX_OPTIONS) as $option) {
                if ($text = static::cleanText($option['label'] ?? null, 200)) {
                    $id = is_string($option['key'] ?? null) && preg_match('/^[a-z0-9_]{1,20}$/', $option['key']) ? $option['key'] : 'o1';
                    for ($n = 1; isset($options[$id]); $n++) {
                        $id = 'o'.$n;
                    }
                    $options[$id] = ['key' => $id, 'label' => $text];
                }
            }
            if (! $options) {
                $errors[$key] ??= __('Kamida bitta variant yozing.');
            }
        }
        $number = fn (string $name) => $type === 'number' && is_numeric($field[$name] ?? null) ? $field[$name] + 0 : null;
        [$min, $max] = [$number('min'), $number('max')];
        if ($min !== null && $max !== null && $min > $max) {
            $errors[$key] ??= __('Eng kichik qiymat eng kattasidan oshmasin.');
        }

        return [
            'key' => $key, 'type' => $type, 'span' => in_array((int) ($field['span'] ?? 12), self::SPANS, true) ? (int) ($field['span'] ?? 12) : 12,
            'required' => $type !== 'note' && ! empty($field['required']), 'label' => $label,
            'placeholder' => static::cleanText($field['placeholder'] ?? null, 200), 'help' => static::cleanText($field['help'] ?? null, 300),
            'link' => $type === 'consent' ? static::cleanLinks($field['link'] ?? null, $key, $errors) : [],
            'options' => array_values($options), 'min' => $min, 'max' => $max, ...($type === 'file' ? static::cleanFile($field) : []),
        ];
    }

    /** @return array{accept: list<string>, size: int, count: int} */
    private static function cleanFile(array $field): array
    {
        $kinds = array_values(array_intersect(array_keys(FormFiles::KINDS), (array) ($field['accept'] ?? [])));

        return [
            'accept' => $kinds ?: ['document'], 'size' => in_array((int) ($field['size'] ?? 10), FormFiles::SIZES, true) ? (int) ($field['size'] ?? 10) : 10,
            'count' => min(FormFiles::MAX_COUNT, max(1, (int) ($field['count'] ?? 1))),
        ];
    }

    private static function cleanSettings(array $settings, array &$errors, ?Form $old): array
    {
        $emails = array_values(array_unique(array_filter(array_map('trim', explode(',', is_string($settings['recipients'] ?? null) ? $settings['recipients'] : '')))));
        if (count($emails) > 5 || array_filter($emails, fn (string $e) => ! filter_var($e, FILTER_VALIDATE_EMAIL))) {
            $errors['recipients'] = __('Email noto\'g\'ri. Bir nechtasini vergul bilan ajrating, ko\'pi bilan 5 ta.');
        }

        return [
            'button' => static::cleanText($settings['button'] ?? null, 60), 'success' => static::cleanText($settings['success'] ?? null, 500),
            'redirect' => static::cleanLinks($settings['redirect'] ?? null, 'redirect', $errors, page: true),
            'contact_any' => ! empty($settings['contact_any']), 'recipients' => implode(', ', $emails),
            'telegram' => static::cleanTelegram((array) ($settings['telegram'] ?? []), $errors, $old),
        ];
    }

    /** @return array{on: bool, token: string, chats: string, template: string} */
    private static function cleanTelegram(array $t, array &$errors, ?Form $old): array
    {
        $token = is_string($t['token'] ?? null) ? trim($t['token']) : '';
        if ($token !== '' && $error = TelegramBot::tokenError($token)) {
            $errors['token'] = $error;
        }
        if ($error = TelegramBot::chatsError($t['chats'] ?? '')) {
            $errors['chats'] = $error;
        }
        $kept = empty($t['saved']) ? '' : (string) ($old->settings['telegram']['token'] ?? '');

        return [
            'on' => ($t['on'] ?? true) !== false, 'token' => $token !== '' ? Crypt::encryptString($token) : $kept, 'chats' => implode(', ', TelegramBot::chats($t['chats'] ?? '')),
            'template' => is_string($t['template'] ?? null) ? mb_substr(trim($t['template']), 0, 2000) : '',
        ];
    }

    /** @return array<string, string> */
    private static function cleanText(mixed $text, int $max): array
    {
        $out = [];
        foreach (Languages::all()->pluck('code') as $code) {
            $value = is_array($text) && is_string($text[$code] ?? null) ? trim($text[$code]) : '';
            if ($value !== '') {
                $out[$code] = mb_substr($value, 0, $max);
            }
        }

        return $out;
    }

    /** @return array<string, string> */
    private static function cleanLinks(mixed $links, string $key, array &$errors, bool $page = false): array
    {
        $links = static::cleanText($links, 500);
        foreach ($links as $code => $link) {
            $url = Menus::url($link);
            if ($url === null || ($page && ! preg_match('~^(/|https?://)~i', $url))) {
                $errors[$key] ??= __('Havola noto\'g\'ri. Masalan: /aloqa yoki https://sayt.uz');
            } else {
                $links[$code] = $url;
            }
        }

        // Xato havola preview orqali ham saytga chiqmasin
        return isset($errors[$key]) ? array_filter($links, fn (string $l) => Menus::url($l) !== null) : $links;
    }
}
