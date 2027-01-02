<?php

namespace App\Cms\Theme;

use App\Filament\Support\InLanguage;
use App\Filament\Support\MediaSelect;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/** theme.json dagi sxemadan admin panel formasini quradi. */
class ThemeForm
{
    public const TYPES = ['text', 'textarea', 'url', 'number', 'color', 'select', 'toggle', 'media'];

    /** @return list<Section> */
    public static function components(array $manifest): array
    {
        return array_map(fn (array $group) => Section::make(__($group['title'] ?? 'Sozlamalar'))->columns(2)
            ->schema(array_values(array_map(fn ($f) => static::field($f), $group['fields'] ?? []))), array_values($manifest['settings'] ?? []));
    }

    private static function field(array $f): mixed
    {
        $label = __($f['label'] ?? $f['key']);
        if (! empty($f['translatable'])) {
            $default = $f['default'] ?? null;
            $field = InLanguage::fieldset($label, function (string $code) use ($f, $default, $label) {
                $input = static::input($f, $f['key'].'.'.$code, $label);

                return method_exists($input, 'placeholder') ? $input->placeholder(is_array($default) ? ($default[$code] ?? null) : $default) : $input;
            });
        } else {
            $field = static::input($f, $f['key'], $label);
            if (array_key_exists('default', $f)) {
                $field->default($f['default']);
            }
            if (! empty($f['help'])) {
                $field->helperText(__($f['help']));
            }
        }

        if (is_array($f['showIf'] ?? null)) {
            $field->visible(function (Get $get) use ($f) {
                foreach ($f['showIf'] as $key => $value) {
                    if ($get($key) != $value) {
                        return false;
                    }
                }

                return true;
            });
        }

        return $field;
    }

    private static function input(array $f, string $name, string $label): mixed
    {
        $input = match ($f['type']) {
            'textarea' => Textarea::make($name)->rows(3)->maxLength(2000),
            'number' => TextInput::make($name)->numeric(),
            'color' => ColorPicker::make($name)->regex('/^#[0-9a-fA-F]{6}$/'),
            'select' => Select::make($name)->options(array_map(fn ($o) => __((string) $o), $f['options'] ?? []))->selectablePlaceholder(false)->live(),
            'toggle' => Toggle::make($name)->inline(false)->live(),
            'media' => MediaSelect::make($name),
            default => TextInput::make($name)->maxLength(500),
        };

        return $input->label($label);
    }
}
