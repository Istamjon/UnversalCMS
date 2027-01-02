<?php

namespace App\Filament\Support;

use App\Cms\Languages;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;

/** Har tilga bittadan maydon: bayroq maydonning o'z qatorida turadi, til nomi ekran o'quvchi uchun qoladi. */
class InLanguage
{
    /** @param Closure(string $code): Field $make */
    public static function fieldset(string $label, Closure $make): Fieldset
    {
        return Fieldset::make($label)->columnSpanFull()
            ->schema(collect(Languages::options())->map(fn ($name, $code) => static::field($make((string) $code), (string) $code, $name))->values()->all());
    }

    private static function field(Field $field, string $code, string $name): Field
    {
        $field->label($name)->hiddenLabel()->validationAttribute($name);

        return $field instanceof TextInput ? $field->prefix(Languages::mark($code), isInline: true) : $field->beforeContent(Languages::mark($code));
    }
}
