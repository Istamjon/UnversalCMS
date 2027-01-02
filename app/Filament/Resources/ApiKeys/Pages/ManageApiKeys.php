<?php

namespace App\Filament\Resources\ApiKeys\Pages;

use App\Filament\Resources\ApiKeys\ApiKeyResource;
use App\Models\ApiKey;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;

class ManageApiKeys extends ManageRecords
{
    protected static string $resource = ApiKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')->label(__('Yangi kalit'))->icon(Heroicon::Plus)->modalSubmitActionLabel(__('Yaratish'))->modalWidth('md')->schema([
                TextInput::make('name')->label(__('Nomi'))->required()->maxLength(120)->placeholder(__('Next.js sayt')),
                TextInput::make('rate_limit')->label(__('Limit, so\'rov/daqiqa'))->numeric()->default(120)->minValue(10)->maxValue(6000)->required(),
            ])->action(function (array $data) {
                [, $plain] = ApiKey::issue($data['name'], (int) $data['rate_limit']);
                Notification::make()->success()->persistent()->title(__('Kalit yaratildi'))
                    ->body(new HtmlString(e(__('Faqat hozir ko\'rinadi.')).'<code class="cms-key">'.e($plain).'</code>'))
                    ->actions([Action::make('copy')->label(__('Nusxalash'))->button()->alpineClickHandler('navigator.clipboard.writeText('.Js::from($plain).'); $el.textContent = '.Js::from(__('Nusxalandi')))])
                    ->send();
            }),
        ];
    }
}
