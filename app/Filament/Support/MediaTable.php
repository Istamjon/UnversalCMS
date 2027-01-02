<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TableSelect;

/** Yangi fayl yuklanganda jadval qaytadan ochiladi, shunda fayl ro'yxatda darhol tanlangan holda turadi. */
class MediaTable extends TableSelect
{
    public function getLivewireKey(): ?string
    {
        return parent::getLivewireKey().'.'.(int) $this->makeGetUtility()('uploads');
    }
}
