<?php

namespace App\Filament\Support;

/** Resurs nomlarini panel tiliga o'giradi. */
trait TranslatedResource
{
    public static function getModelLabel(): string
    {
        return __(parent::getModelLabel());
    }

    public static function getPluralModelLabel(): string
    {
        return __(parent::getPluralModelLabel());
    }
}
