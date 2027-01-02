<?php

namespace App\Cms\Content;

use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Form;
use App\Models\Media;
use Illuminate\Support\Carbon;

/**
 * Yozuvning matndan tashqari maydonlari: turning o'ziniki (vakansiyada maosh, muddat) va paneldan qo'shilganlari.
 * Umumiy qiymatlar entries.meta da, til bo'yicha alohida yoziladiganlari entry_translations.fields da turadi.
 */
class Fields
{
    public const TYPES = ['text', 'textarea', 'number', 'date', 'url', 'toggle', 'select', 'media'];

    public const CURRENCIES = ['UZS', 'USD', 'EUR', 'RUB', 'KZT'];

    public const EMPLOYMENT = ['full_time', 'part_time', 'contractor', 'temporary', 'intern'];

    public const COUNTRIES = ['UZ', 'KZ', 'KG', 'TJ', 'TM', 'AZ', 'GE', 'RU', 'TR', 'AE', 'DE', 'PL', 'GB', 'US'];

    /** Turning o'z maydonlari. "show" yo'q bo'lsa, saytdagi ro'yxatda ham chiqadi. */
    private const BUILTIN = [
        'case' => [
            ['key' => 'client', 'type' => 'text'],
            ['key' => 'industry', 'type' => 'text', 'translatable' => true],
            ['key' => 'year', 'type' => 'number', 'min' => 1900, 'max' => 2100, 'plain' => true],
            ['key' => 'project_url', 'type' => 'url'],
            ['key' => 'result', 'type' => 'textarea', 'translatable' => true, 'show' => false],
        ],
        'vacancy' => [
            ['key' => 'employment', 'type' => 'select', 'options' => self::EMPLOYMENT],
            ['key' => 'location', 'type' => 'text', 'translatable' => true],
            ['key' => 'country', 'type' => 'select', 'options' => self::COUNTRIES, 'show' => false],
            ['key' => 'remote', 'type' => 'toggle'],
            ['key' => 'salary_min', 'type' => 'number', 'min' => 0, 'max' => 999999999999, 'show' => false],
            ['key' => 'salary_max', 'type' => 'number', 'min' => 0, 'max' => 999999999999, 'show' => false],
            ['key' => 'currency', 'type' => 'select', 'options' => self::CURRENCIES, 'show' => false],
            ['key' => 'deadline', 'type' => 'date'],
            ['key' => 'form_id', 'type' => 'form', 'show' => false],
        ],
    ];

    /** @return list<array<string, mixed>> */
    public static function builtin(EntryType $type): array
    {
        return self::BUILTIN[$type->value] ?? [];
    }

    /** Paneldan qo'shilganlari. @return list<array<string, mixed>> */
    public static function custom(EntryType $type): array
    {
        return array_values(array_filter((array) Settings::get('fields.'.$type->value, []),
            fn ($f) => is_array($f) && is_string($f['key'] ?? null) && in_array($f['type'] ?? null, self::TYPES, true)));
    }

    /** @return list<array<string, mixed>> */
    public static function of(EntryType $type): array
    {
        return [...self::builtin($type), ...self::custom($type)];
    }

    public static function label(array $field, string $locale): string
    {
        if (! isset($field['label'])) {
            return __('site.fields.'.$field['key'], [], $locale);
        }

        return (string) (($field['label'][$locale] ?? '') ?: ($field['label'][Languages::default()] ?? '') ?: $field['key']);
    }

    /**
     * Sozlamadan kelgan ro'yxatni tartibga soladi. Kalit bir marta beriladi va keyin o'zgarmaydi: yozuvlardagi qiymat shunga bog'langan.
     *
     * @param  array<int|string, mixed>  $rows
     */
    public static function define(EntryType $type, array $rows): void
    {
        $taken = array_column(self::builtin($type), 'key');
        $known = array_column(self::custom($type), null, 'key');
        $out = [];
        foreach ($rows as $row) {
            $label = array_filter(array_map(fn ($v) => mb_substr(trim((string) $v), 0, 80), array_intersect_key((array) ($row['label'] ?? []), array_flip(Languages::codes()))));
            if (! $label || ! in_array($row['type'] ?? null, self::TYPES, true)) {
                continue;
            }
            $key = is_string($row['key'] ?? null) && isset($known[$row['key']]) && ! in_array($row['key'], $taken, true) ? $row['key'] : null;
            if ($key === null) {
                $base = 'f_'.(mb_substr(str_replace('-', '_', EntryService::slugify($label[Languages::default()] ?? reset($label))), 0, 40) ?: 'maydon');
                // O'chirilgan maydon kaliti qayta berilmaydi: uning eski qiymatlari yangi maydonda chiqib qolardi
                $used = [...$taken, ...array_keys($known), ...(array) Settings::get('fields.used.'.$type->value, [])];
                for ($key = $base, $i = 2; in_array($key, $used, true); $i++) {
                    $key = $base.'_'.$i;
                }
            }
            $taken[] = $key;
            $out[] = array_filter([
                'key' => $key, 'type' => $row['type'], 'label' => $label,
                'options' => $row['type'] === 'select' ? array_values(array_unique(array_filter(array_map(fn ($o) => mb_substr(trim((string) $o), 0, 120), (array) ($row['options'] ?? []))))) : null,
            ], fn ($v) => $v !== null) + ['translatable' => in_array($row['type'], ['text', 'textarea', 'url'], true) && ! empty($row['translatable']), 'show' => (bool) ($row['show'] ?? true)];
        }
        Settings::put([
            'fields.'.$type->value => $out,
            'fields.used.'.$type->value => array_values(array_unique([...(array) Settings::get('fields.used.'.$type->value, []), ...array_column($out, 'key')])),
        ]);
    }

    /**
     * Formadan yoki API'dan kelgan qiymatlarni eskisining ustiga qo'yadi. Ta'rifi yo'q kalitlar tegilmay qoladi.
     *
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     * @return array<string, mixed>|null
     */
    public static function merge(EntryType $type, ?array $old, ?array $new, bool $translatable): ?array
    {
        $out = $old ?? [];
        foreach (self::of($type) as $field) {
            if ((bool) ($field['translatable'] ?? false) !== $translatable || ! array_key_exists($field['key'], $new ?? [])) {
                continue;
            }
            $value = self::clean($field, $new[$field['key']]);
            if ($value === null) {
                unset($out[$field['key']]);
            } else {
                $out[$field['key']] = $value;
            }
        }

        return $out ?: null;
    }

    /** Turiga to'g'ri kelmagan qiymat null bo'ladi: maydon turi keyin almashtirilsa ham sayt buzilmaydi. */
    public static function clean(array $field, mixed $value): string|int|float|bool|null
    {
        if (! is_scalar($value) || $value === '') {
            return null;
        }
        $text = trim((string) $value);

        return match ($field['type']) {
            'text' => mb_substr($text, 0, 255) ?: null,
            'textarea' => mb_substr($text, 0, 5000) ?: null,
            'url' => Sanitizer::url(mb_substr($text, 0, 500)) ?: null,
            'number' => is_numeric($text) && $text >= ($field['min'] ?? -1e15) && $text <= ($field['max'] ?? 1e15) ? $text + 0 : null,
            'date' => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $text, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $m[0] : null,
            'toggle' => filter_var($value, FILTER_VALIDATE_BOOL) ?: null,
            'select' => in_array($text, $field['options'] ?? [], true) ? $text : null,
            'media', 'form' => ctype_digit($text) && (int) $text > 0 ? (int) $text : null,
            default => null,
        };
    }

    public static function value(EntryTranslation $t, string $key): string|int|float|bool|null
    {
        foreach (self::of($t->type) as $field) {
            if ($field['key'] === $key) {
                return self::clean($field, (($field['translatable'] ?? false) ? $t->fields : $t->entry->meta)[$key] ?? null);
            }
        }

        return null;
    }

    /**
     * To'ldirilgan maydonlar, tayyor matni bilan.
     *
     * @param  bool  $all  Ro'yxatda ko'rinmaydiganlari ham (API uchun)
     * @return list<array{key: string, type: string, label: string, value: mixed, text: string, url: ?string, media: ?Media}>
     */
    public static function show(EntryTranslation $t, bool $all = false): array
    {
        $out = [];
        foreach (self::of($t->type) as $field) {
            $value = $all || ($field['show'] ?? true) ? self::value($t, $field['key']) : null;
            if ($value === null) {
                continue;
            }
            $media = $field['type'] === 'media' ? Media::find($value) : null;
            if ($field['type'] === 'media' && ! $media || $field['type'] === 'form' && ! Form::whereKey($value)->exists()) {
                continue;
            }
            $out[] = ['key' => $field['key'], 'type' => $field['type'], 'label' => self::label($field, $t->locale), 'value' => $value,
                'text' => self::text($field, $value, $t->locale, $media), 'url' => $field['type'] === 'url' ? (string) $value : $media?->url(), 'media' => $media];
        }

        return $out;
    }

    private static function text(array $field, mixed $value, string $locale, ?Media $media): string
    {
        return match (true) {
            $field['type'] === 'toggle' => __('site.yes', [], $locale),
            $field['type'] === 'date' => Carbon::parse($value)->format('d.m.Y'),
            $field['type'] === 'number' && ! ($field['plain'] ?? false) => self::number($value),
            $field['type'] === 'url' => (string) preg_replace('~^(https?://(www\.)?|mailto:|tel:)|/$~i', '', (string) $value),
            $field['type'] === 'media' => $media?->altFor($locale) ?: (string) $media?->name,
            $field['key'] === 'employment' => __('site.employment.'.$value, [], $locale),
            default => (string) $value,
        };
    }

    private static function number(int|float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ' '), '0'), ',');
    }

    /** Maosh bitta satrda: "5 000 000 - 8 000 000 UZS". */
    public static function salary(EntryTranslation $t): string
    {
        $min = self::value($t, 'salary_min');
        $max = self::value($t, 'salary_max');
        if (! $min && ! $max) {
            return '';
        }
        $sum = match (true) {
            $min && $max && $min != $max => self::number($min).' - '.self::number($max),
            $min && ! $max => __('site.salary_from', ['value' => self::number($min)], $t->locale),
            ! $min && (bool) $max => __('site.salary_to', ['value' => self::number($max)], $t->locale),
            default => self::number($min),
        };

        return $sum.' '.(self::value($t, 'currency') ?? 'UZS');
    }

    /** Muddati o'tgan vakansiya. Oxirgi kunning o'zi hali ochiq. */
    public static function expired(EntryTranslation $t): bool
    {
        $deadline = $t->type === EntryType::Job ? self::value($t, 'deadline') : null;

        return $deadline !== null && $deadline < now()->inSiteTime()->toDateString();
    }

    /** Rasm qo'shimcha maydonida turgan yozuvlar. @return list<int> */
    public static function entriesWithMedia(int $id): array
    {
        $ids = [];
        foreach (EntryType::cases() as $type) {
            foreach (array_filter(self::custom($type), fn (array $f) => $f['type'] === 'media') as $field) {
                array_push($ids, ...Entry::withTrashed()->where('type', $type->value)->where('meta->'.$field['key'], $id)->pluck('id')->all());
            }
        }

        return $ids;
    }
}
