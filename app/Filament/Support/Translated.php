<?php

namespace App\Filament\Support;

use Illuminate\Contracts\Support\Htmlable;

/**
 * Statik xossadagi nomlarni panel tiliga o'giradi. Manba matn o'zbekcha, tarjimalar lang/ru.json va lang/en.json da.
 * Menyu guruhi bu yerda emas, AdminPanelProvider ichida o'giriladi: u kalit vazifasini ham bajaradi.
 */
trait Translated
{
    public static function getNavigationLabel(): string
    {
        return __(parent::getNavigationLabel());
    }

    public function getTitle(): string|Htmlable
    {
        return is_string($title = parent::getTitle()) ? __($title) : $title;
    }
}
